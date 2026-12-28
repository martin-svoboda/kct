<?php

namespace Kct\Blocks;

use Kct\Features\Membership;
use Kct\Membership\ApplicationForm;
use Kct\Membership\Config;
use Kct\Membership\Pricing;
use Kct\Membership\Sex;
use KctDeps\Wpify\PluginUtils\PluginUtils;
use KctDeps\Wpify\Template\WordPressTemplate;

/**
 * Blok „Členská přihláška“.
 *
 * Dokud se přihlášky nepřijímají, dostane návštěvník vysvětlení a správce
 * seznam, co chybí nastavit — platí to i na webu bez WooCommerce.
 */
class MembershipFormBlock {
	/**
	 * Našeptávač adres z RÚIAN (registr adres ČÚZK). Zdarma, bez klíče a povoluje
	 * dotazy přímo z prohlížeče, takže adresa se neposílá přes náš server.
	 */
	const ADDRESS_URL = 'https://ags.cuzk.gov.cz/arcgis/rest/services/RUIAN/Vyhledavaci_sluzba_nad_daty_RUIAN/MapServer/exts/GeocodeSOE/tables/1/suggest';

	public function __construct(
		private PluginUtils $utils,
		private WordPressTemplate $template,
		private Config $config
	) {
		add_action( 'init', array( $this, 'register' ) );
	}

	public function register(): void {
		register_block_type(
			$this->utils->get_plugin_path( 'blocks/membership-form' ),
			array(
				'render_callback'     => array( $this, 'render' ),
				'style_handles'       => array( Membership::ASSET ),
				'view_script_handles' => array( Membership::ASSET ),
			)
		);
	}

	public function render(): string {
		if ( ! $this->config->is_open() ) {
			return (string) $this->template->render(
				'membership/closed',
				null,
				array(
					'problems' => current_user_can( 'manage_options' ) ? $this->config->problems() : array(),
				)
			);
		}

		$prices   = $this->config->prices();
		$magazine = $prices[ Pricing::MAGAZINE ];
		$person   = fn( int|string $index ): string => (string) $this->template->render(
			'membership/person',
			null,
			array(
				'index'          => $index,
				'field'          => array( $this, 'field' ),
				'countries'      => WC()->countries->get_countries(),
				'magazine_price' => null !== $magazine ? $this->money( $magazine ) : '',
				'family_rule'    => Config::family_rule(),
			)
		);

		return (string) $this->template->render(
			'blocks/membership-form',
			null,
			array(
				'field'        => array( $this, 'field' ),
				'person'       => $person,
				'steps'        => $this->steps( 0 ),
				'year'         => $this->config->year(),
				'price_list'   => $this->price_list( $prices ),
				'privacy_text' => Config::birth_number_notice(),
				'privacy_url'  => get_privacy_policy_url(),
				'script_data'  => $this->script_data(),
			)
		);
	}

	private function steps( int $current ): string {
		return (string) $this->template->render( 'membership/steps', null, array( 'current' => $current ) );
	}

	/** Jedno pole formuláře; popis parametrů je v šabloně membership/field. */
	public function field( array $args ): string {
		return (string) $this->template->render( 'membership/field', null, $args );
	}

	/** Cena jako prostý text, třeba „540 Kč“. */
	private function money( float $amount ): string {
		return html_entity_decode( wp_strip_all_tags( wc_price( $amount ) ) );
	}

	/** @return array<string,string> Popisek řádku ceníku => cena. */
	private function price_list( array $prices ): array {
		$list = array();

		foreach ( $this->type_labels( true ) as $type => $label ) {
			if ( null !== $prices[ $type ] ) {
				$list[ $label ] = $this->money( $prices[ $type ] );
			}
		}

		return $list;
	}

	/**
	 * Popisky sloupců ceníku pro návštěvníka.
	 *
	 * @param bool $short Krátce do ceníku, nebo celou větou do souhrnu příspěvku.
	 */
	private function type_labels( bool $short ): array {
		$child  = Pricing::CHILD_MAX_AGE;
		$junior = Pricing::JUNIOR_MAX_AGE;
		$adult  = Pricing::ADULT_MAX_AGE;
		/* translators: %d: věk. */
		$up_to = sprintf( __( 'do %d let', 'kct' ), $child );
		/* translators: 1: věk od, 2: věk do. */
		$range = __( '%1$d–%2$d let', 'kct' );
		/* translators: %d: věk. */
		$from = sprintf( __( 'od %d let', 'kct' ), $adult + 1 );
		$ages = array(
			Pricing::CHILD  => $up_to,
			Pricing::JUNIOR => sprintf( $range, $child + 1, $junior ),
			Pricing::ADULT  => sprintf( $range, $junior + 1, $adult ),
			Pricing::SENIOR => $from,
		);

		if ( $short ) {
			return array_map( 'ucfirst', $ages ) + array(
				Pricing::DISABLED      => __( 'Průkaz ZTP nebo ZTP/P', 'kct' ),
				Pricing::FAMILY_HEAD   => __( 'Rodina – první osoba', 'kct' ),
				Pricing::FAMILY_MEMBER => __( 'Rodina – každá další osoba', 'kct' ),
			);
		}

		return array_map(
			/* translators: %s: věkové rozpětí, třeba „do 18 let“. */
			static fn( string $age ): string => sprintf( __( 'Členství %s', 'kct' ), $age ),
			$ages
		) + array(
			Pricing::DISABLED      => __( 'Členství s průkazem ZTP nebo ZTP/P', 'kct' ),
			Pricing::FAMILY_HEAD   => __( 'Rodinné členství, platí za rodinu', 'kct' ),
			Pricing::FAMILY_MEMBER => __( 'Rodinné členství', 'kct' ),
			Pricing::MAGAZINE      => __( 'Časopis Turista', 'kct' ),
		);
	}

	private function script_data(): array {
		return array(
			'url'          => rest_url( 'kct/v1/membership' ),
			'year'         => $this->config->year(),
			'prices'       => $this->config->prices(),
			'types'        => $this->type_labels( false ),
			'childMaxAge'  => Pricing::CHILD_MAX_AGE,
			'juniorMaxAge' => Pricing::JUNIOR_MAX_AGE,
			'adultMaxAge'  => Pricing::ADULT_MAX_AGE,
			'maxAdults'    => Pricing::MAX_ADULTS,
			'maxPersons'   => ApplicationForm::MAX_PERSONS,
			'guardianAge'  => ApplicationForm::GUARDIAN_AGE,
			'male'         => Sex::MALE,
			'female'       => Sex::FEMALE,
			'addressUrl'   => self::ADDRESS_URL,
			'locale'       => str_replace( '_', '-', get_locale() ),
			'currency'     => get_woocommerce_currency(),
			'messages'     => array(
				/* translators: %s: datum narození. */
				'born'        => __( 'Datum narození: %s', 'kct' ),
				'birthNumber' => ApplicationForm::birth_number_error(),
				'person'      => __( 'Další osoba', 'kct' ),
				'family'      => Config::family_rule(),
				/* translators: %s: odkaz na pole. */
				'fixOne'      => __( 'Opravte prosím jeden údaj: %s.', 'kct' ),
				/* translators: %s: odkazy na pole. */
				'fixMany'     => __( 'Opravte prosím tyto údaje: %s.', 'kct' ),
				'failed'      => __( 'Přihlášku se nepodařilo odeslat. Zkuste to prosím znovu.', 'kct' ),
				'sending'     => __( 'Odesílám…', 'kct' ),
			),
		);
	}
}
