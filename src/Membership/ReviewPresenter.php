<?php

namespace Kct\Membership;

use Kct\Models\MembershipModel;
use KctDeps\Wpify\Template\WordPressTemplate;

/**
 * Detail přihlášky — stejný pro odkaz z e-mailu i pro administraci.
 *
 * Údaje jsou v pořadí, v jakém je chce formulář centrální evidence KČT, aby se
 * daly opisovat shora dolů.
 */
class ReviewPresenter {
	const ACTION_FIELD = 'kct_membership_action';

	/** Parametr adresy s výsledkem poslední akce. */
	const RESULT_ARG = 'vysledek';

	public function __construct(
		private Applications $applications,
		private WordPressTemplate $template
	) {
	}

	public static function nonce_action( MembershipModel $application ): string {
		return 'kct_membership_' . $application->id;
	}

	/**
	 * Provede akci z odeslaného formuláře. Oprávnění ověřuje volající.
	 *
	 * @return bool|null Null, když se nic neodeslalo.
	 */
	public function handle( MembershipModel $application, string $by ): ?bool {
		if ( ! isset( $_POST[ self::ACTION_FIELD ] ) ) {
			return null;
		}

		$nonce = sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ?? '' ) );

		if ( ! wp_verify_nonce( $nonce, self::nonce_action( $application ) ) ) {
			return false;
		}

		return $this->applications->perform( sanitize_key( wp_unslash( $_POST[ self::ACTION_FIELD ] ) ), $application, $by );
	}

	/**
	 * @param string $action_url Kam se odesílají tlačítka.
	 * @param string $result     `ok`, `chyba`, nebo prázdný řetězec.
	 */
	public function render( MembershipModel $application, string $action_url, string $result ): string {
		$order = $this->applications->order( $application );
		$data  = $this->applications->data( $application );

		return $this->template->render(
			'membership/review',
			null,
			array(
				'application' => $application,
				'order'       => $order,
				'is_open'     => State::NEW === $application->state,
				'is_paid'     => $this->applications->is_paid( $application ),
				'can_confirm' => $this->applications->can_confirm( $application ),
				'state_label' => State::labels()[ $application->state ] ?? '',
				'persons'     => $data ? $this->persons( $data ) : array(),
				'action_url'  => $action_url,
				'result'      => $result,
			)
		);
	}

	/** @return array<int,array{heading:string,rows:array<string,string>}> */
	private function persons( array $data ): array {
		$countries  = WC()->countries->get_countries();
		$head       = $data['persons'][0];
		$head_name  = trim( $head['first_name'] . ' ' . $head['last_name'] );
		$has_family = in_array( true, array_column( $data['persons'], 'family' ), true );
		$persons    = array();

		foreach ( $data['persons'] as $index => $person ) {
			$in_family = $has_family && ( 0 === $index || $person['family'] );
			$stamp     = __( 'ne', 'kct' );

			if ( $in_family ) {
				$stamp = 0 === $index ? __( 'plátce', 'kct' ) : __( 'člen', 'kct' );
			}

			$rows = array(
				__( 'Titul před', 'kct' )          => $person['title_before'],
				__( 'Jméno', 'kct' )               => $person['first_name'],
				__( 'Příjmení', 'kct' )            => $person['last_name'],
				__( 'Titul za', 'kct' )            => $person['title_after'],
				__( 'Občanství', 'kct' )           => $countries[ $person['citizenship'] ] ?? $person['citizenship'],
				__( 'Rodné číslo', 'kct' )         => $person['birth_number'],
				__( 'Datum narození', 'kct' )      => wp_date( 'j. n. Y', strtotime( $person['birth_date'] . ' 12:00:00 UTC' ) ),
				__( 'Pohlaví', 'kct' )             => Sex::labels()[ $person['sex'] ] ?? '',
				__( 'Zdravotní postižení', 'kct' ) => $person['disabled'] ? __( 'ano', 'kct' ) : __( 'ne', 'kct' ),
				__( 'Rodinná známka', 'kct' )      => $stamp,
				__( 'Plátce známky', 'kct' )       => $in_family && $index > 0 ? $head_name : '',
				__( 'Průkaz', 'kct' )              => __( 'elektronický', 'kct' ),
				__( 'Předplatné časopisu', 'kct' ) => $person['magazine'] ? __( 'ano', 'kct' ) : __( 'ne', 'kct' ),
				__( 'Ulice', 'kct' )               => $person['street'],
				__( 'Číslo popisné', 'kct' )       => $person['house_number'],
				__( 'Číslo orientační', 'kct' )    => $person['orientation_number'],
				__( 'Obec', 'kct' )                => $person['city'],
				__( 'Městská část', 'kct' )        => $person['city_part'],
				__( 'PSČ', 'kct' )                 => $person['postcode'],
				__( 'Země', 'kct' )                => $countries[ $person['country'] ] ?? $person['country'],
				__( 'E-mail', 'kct' )              => $person['email'],
				__( 'Telefon', 'kct' )             => $person['phone'],
				__( 'Zákonný zástupce', 'kct' )    => 0 === $index ? $data['guardian'] : '',
			);

			$persons[] = array(
				'heading' => trim( $person['first_name'] . ' ' . $person['last_name'] ),
				'rows'    => array_filter( $rows, static fn( string $value ): bool => '' !== $value ),
			);
		}

		return $persons;
	}
}
