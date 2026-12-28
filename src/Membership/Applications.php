<?php

namespace Kct\Membership;

use Kct\Models\MembershipModel;
use Kct\Repositories\MembershipRepository;
use Kct\Security\Cipher;
use WC_Order;
use WP_Error;

/**
 * Evidence přihlášek: založení a všechno, co s nimi zpracovatel dělá.
 *
 * Údaje členů maže jediná metoda, close(). Stav objednávky ji volá jen
 * u nezaplacené zrušené — zaplacená přihláška se uzavírá výhradně rukou.
 *
 * Zaplacená objednávka se řídí přihláškou: „Zpracovává se“, dokud člen není
 * v evidenci, „Dokončeno“ až po zápisu.
 */
class Applications {
	const ACTION_CONFIRM  = 'confirm';
	const ACTION_REGISTER = 'register';
	const ACTION_CANCEL   = 'cancel';

	/** Zvlášť, aby stránka otevřená před příchodem platby nezrušila zaplacenou přihlášku. */
	const ACTION_CANCEL_PAID = 'cancel_paid';

	/** Pošle odkaz k platbě tomu, kdo ji nedokončil. */
	const PAYMENT_LINK_HOOK = 'kct_membership_payment_link';

	/** Kdo zrovna ručně potvrzuje platbu. */
	private string $actor = '';

	public function __construct(
		private MembershipRepository $repository,
		private OrderFactory $orders,
		private Config $config,
		private Cipher $cipher
	) {
	}

	/**
	 * @param array $data Údaje z ApplicationForm, už zkontrolované.
	 */
	public function create( array $data, array $quote ): WC_Order|WP_Error {
		$payload = $this->cipher->encrypt( (string) wp_json_encode( $data ) );

		if ( null === $payload ) {
			return new WP_Error( 'kct_membership_cipher', __( 'Přihlášku se nepodařilo bezpečně uložit.', 'kct' ) );
		}

		$order = $this->orders->create( $data, $quote );

		if ( is_wp_error( $order ) ) {
			return $order;
		}

		$application             = $this->repository->create();
		$application->order_id   = $order->get_id();
		$application->state      = State::NEW;
		$application->year       = $this->config->year();
		$application->payload    = $payload;
		$application->created_at = time();

		try {
			$this->repository->save( $application );
		} catch ( \Throwable $e ) {
			// Objednávka bez přihlášky by se dala zaplatit, ale nikdo by nevěděl za koho.
			$order->delete( true );
			wc_get_logger()->error( 'Uložení členské přihlášky selhalo: ' . $e->getMessage(), array( 'source' => 'kct' ) );

			return new WP_Error( 'kct_membership_save', __( 'Přihlášku se nepodařilo uložit.', 'kct' ) );
		}

		// Kategorie zdarma: platební stránka by objednávku s nulou odmítla.
		if ( ! $order->needs_payment() ) {
			$order->payment_complete();

			return $order;
		}

		wp_schedule_single_event( time() + HOUR_IN_SECONDS, self::PAYMENT_LINK_HOOK, array( $order->get_id() ) );

		return $order;
	}

	public function find( int $id ): ?MembershipModel {
		return $id > 0 ? $this->repository->get( $id ) : null;
	}

	public function find_by_order( WC_Order $order ): ?MembershipModel {
		return OrderFactory::is_membership( $order ) ? $this->repository->find_by_order( $order->get_id() ) : null;
	}

	public function order( MembershipModel $application ): ?WC_Order {
		$order = wc_get_order( $application->order_id );

		return $order instanceof WC_Order ? $order : null;
	}

	public function is_paid( MembershipModel $application ): bool {
		return (bool) $this->order( $application )?->is_paid();
	}

	/** Vrácenou ani zrušenou objednávku nejde znovu označit za zaplacenou. */
	public function can_confirm( MembershipModel $application ): bool {
		return (bool) $this->order( $application )?->has_status( array( 'pending', 'on-hold', 'failed' ) );
	}

	/**
	 * Údaje z přihlášky. Prázdné pole u uzavřené, nebo když se nedají rozšifrovat.
	 */
	public function data( MembershipModel $application ): array {
		$data = json_decode( $this->cipher->decrypt( $application->payload ), true );

		return is_array( $data ) ? $data : array();
	}

	/**
	 * Provede akci zpracovatele.
	 *
	 * @param string $action Jedna z ACTION_*.
	 * @param string $by     E-mail zpracovatele.
	 */
	public function perform( string $action, MembershipModel $application, string $by ): bool {
		if ( State::NEW !== $application->state ) {
			return false;
		}

		switch ( $action ) {
			case self::ACTION_CONFIRM:
				return $this->confirm_payment( $application, $by );
			case self::ACTION_REGISTER:
				return $this->is_paid( $application ) && $this->register( $application, $by );
			case self::ACTION_CANCEL:
				return ! $this->is_paid( $application ) && $this->cancel( $application, $by );
			case self::ACTION_CANCEL_PAID:
				return $this->cancel( $application, $by );
		}

		return false;
	}

	/**
	 * Stav, který má mít zaplacená objednávka přihlášky.
	 *
	 * Zrušené přihlášce ho web neurčuje: peníze, které dorazily pozdě, vyřizuje člověk.
	 */
	public function paid_status( WC_Order $order ): ?string {
		return match ( $this->find_by_order( $order )?->state ) {
			State::NEW        => 'processing',
			State::REGISTERED => 'completed',
			default           => null,
		};
	}

	/** Kdo zrovna ručně potvrzuje platbu — tomu se o ní e-mail neposílá. */
	public function actor(): string {
		return $this->actor;
	}

	/**
	 * Zruší přihlášku i objednávku.
	 *
	 * @param string $by Prázdné, když ruší web po uplynutí lhůty.
	 */
	public function cancel( MembershipModel $application, string $by ): bool {
		// Nejdřív přihláška: změna stavu objednávky se vrací hákem zpátky sem
		// a podle uzavřeného stavu pozná, že už není co dělat.
		if ( ! $this->close( $application, State::CANCELLED, $by ) ) {
			return false;
		}

		$order = $this->order( $application );

		if ( $order && ! $order->has_status( array( 'cancelled', 'refunded' ) ) ) {
			$order->update_status(
				'cancelled',
				'' === $by
					? __( 'Členská přihláška zrušena automaticky, platba nedorazila.', 'kct' )
					/* translators: %s: e-mail zpracovatele. */
					: sprintf( __( 'Členskou přihlášku zrušil zpracovatel %s.', 'kct' ), $by )
			);
		}

		return true;
	}

	/** Uzavře přihlášku a smaže údaje členů. False, když ji mezitím uzavřel někdo jiný. */
	public function close( MembershipModel $application, string $state, string $by ): bool {
		return $this->repository->close( $application->id, $state, $by );
	}

	public function mark_reminded( MembershipModel $application ): void {
		$this->repository->mark_reminded( $application->id );
	}

	private function register( MembershipModel $application, string $by ): bool {
		// Nejdřív přihláška, stav objednávky se podle ní řídí.
		if ( ! $this->close( $application, State::REGISTERED, $by ) ) {
			return false;
		}

		/* translators: %s: e-mail zpracovatele. */
		$this->order( $application )?->update_status( 'completed', sprintf( __( 'Zápis do evidence KČT potvrdil zpracovatel %s.', 'kct' ), $by ) );

		return true;
	}

	private function confirm_payment( MembershipModel $application, string $by ): bool {
		if ( ! $this->can_confirm( $application ) ) {
			return false;
		}

		$order       = $this->order( $application );
		$this->actor = $by;

		try {
			/* translators: %s: e-mail zpracovatele. */
			$order->add_order_note( sprintf( __( 'Platbu podle výpisu z účtu potvrdil zpracovatel %s.', 'kct' ), $by ) );
			$order->payment_complete();
		} finally {
			$this->actor = '';
		}

		return $order->is_paid();
	}
}
