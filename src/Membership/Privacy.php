<?php

namespace Kct\Membership;

use Kct\Models\MembershipModel;
use Kct\Repositories\MembershipRepository;
use WC_Order;

/**
 * Napojení přihlášek na nástroje WordPressu a WooCommerce pro osobní údaje.
 *
 * Týká se jen otevřených přihlášek, uzavřená už žádné údaje nemá. E-mail osoby
 * je v zašifrovaných datech, takže se kvůli hledání musí všechny rozšifrovat.
 */
class Privacy {
	const ID = 'kct-membership';

	public function __construct(
		private Applications $applications,
		private MembershipRepository $repository,
		private ReviewPresenter $presenter
	) {
	}

	/** Volá se z Features\Membership, jen když je WooCommerce zapnutý. */
	public function setup(): void {
		add_filter( 'wp_privacy_personal_data_exporters', array( $this, 'add_exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( $this, 'add_eraser' ) );
		add_action( 'woocommerce_privacy_before_remove_order_personal_data', array( $this, 'anonymize_order' ) );
	}

	public function add_exporter( array $exporters ): array {
		$exporters[ self::ID ] = array(
			'exporter_friendly_name' => __( 'Členské přihlášky', 'kct' ),
			'callback'               => array( $this, 'export' ),
		);

		return $exporters;
	}

	public function add_eraser( array $erasers ): array {
		$erasers[ self::ID ] = array(
			'eraser_friendly_name' => __( 'Členské přihlášky', 'kct' ),
			'callback'             => array( $this, 'erase' ),
		);

		return $erasers;
	}

	/** @return array{data:array,done:bool} Jen osoby s tímto e-mailem, ne ostatní z téže přihlášky. */
	public function export( string $email ): array {
		$items = array();

		foreach ( $this->repository->find_open() as $application ) {
			$data    = $this->applications->data( $application );
			$persons = $data ? $this->presenter->persons( $data ) : array();

			foreach ( $this->matches( $data, $email ) as $index ) {
				$rows = array();

				foreach ( $persons[ $index ]['rows'] as $name => $value ) {
					$rows[] = array(
						'name'  => $name,
						'value' => $value,
					);
				}

				$items[] = array(
					'group_id'    => self::ID,
					'group_label' => __( 'Členské přihlášky', 'kct' ),
					'item_id'     => self::ID . '-' . $application->id . '-' . $index,
					'data'        => $rows,
				);
			}
		}

		return array(
			'data' => $items,
			'done' => true,
		);
	}

	/**
	 * Nezaplacenou přihlášku plátce zruší i s údaji. Zaplacenou a cizí, ve které
	 * je člověk jen jednou z osob, musí vyřídit zpracovatel.
	 *
	 * @return array{items_removed:bool,items_retained:bool,messages:string[],done:bool}
	 */
	public function erase( string $email ): array {
		$removed  = false;
		$messages = array();

		foreach ( $this->repository->find_open() as $application ) {
			$matches = $this->matches( $this->applications->data( $application ), $email );

			if ( ! $matches ) {
				continue;
			}

			if ( in_array( 0, $matches, true ) && ! $this->applications->is_paid( $application ) && $this->applications->cancel( $application, wp_get_current_user()->user_email ) ) {
				$removed = true;
				continue;
			}

			$messages[] = sprintf(
				/* translators: %d: číslo přihlášky. */
				__( 'Přihláška č. %d je zaplacená, nebo ji podal někdo jiný. Vyřiďte ji ručně v KČT → Přihlášky.', 'kct' ),
				$application->order_id
			);
		}

		return array(
			'items_removed'  => $removed,
			'items_retained' => (bool) $messages,
			'messages'       => $messages,
			'done'           => true,
		);
	}

	/**
	 * WooCommerce při výmazu objednávky nechává názvy položek, ve kterých jsou
	 * u přihlášek jména všech osob. S objednávkou bez údajů ztrácí smysl
	 * i otevřená přihláška.
	 *
	 * @param WC_Order $order
	 */
	public function anonymize_order( $order ): void {
		if ( ! OrderFactory::is_membership( $order ) ) {
			return;
		}

		foreach ( $order->get_items() as $item ) {
			$item->set_name( OrderFactory::item_parts( $item->get_name() )['detail'] );
			$item->save();
		}

		$application = $this->applications->find_by_order( $order );

		if ( $application ) {
			$this->applications->close( $application, State::CANCELLED, '' );
		}
	}

	/** @return int[] Pořadí osob s tímto e-mailem; 0 je plátce. */
	private function matches( array $data, string $email ): array {
		return array_keys(
			array_filter(
				$data['persons'] ?? array(),
				static fn( array $person ): bool => '' !== $email && 0 === strcasecmp( $person['email'], $email )
			)
		);
	}
}
