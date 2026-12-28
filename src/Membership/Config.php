<?php

namespace Kct\Membership;

use Kct\Repositories\SettingsRepository;
use Kct\Security\Cipher;

/**
 * Nastavení přihlášek a odpověď na otázku, jestli se dají přijímat.
 *
 * Rozlišují se dvě věci. **Připravený** modul má WooCommerce a heslo
 * zpracovatelů: ukazuje menu, obsluhuje odkazy a hlídá lhůty. **Otevřený** navíc
 * přijímá nové přihlášky. Kdo příjem vypne, může dál dokončit to, co už přišlo.
 */
class Config {
	const ENABLED        = 'membership_enabled';
	const PRICE_LISTS    = 'membership_price_lists';
	const STATUTES_URL   = 'membership_statutes_url';
	const PASSWORD_FIELD = 'membership_password';

	/** Otisk hesla zpracovatelů. Mimo `kct_options`, aby se neposílal do formuláře nastavení. */
	const PASSWORD_OPTION = 'kct_membership_password';

	const PASSWORD_MIN_LENGTH = 10;

	public function __construct(
		private SettingsRepository $settings,
		private Cipher $cipher
	) {
	}

	public function has_woocommerce(): bool {
		return class_exists( 'WooCommerce' );
	}

	public function is_set_up(): bool {
		return $this->has_woocommerce() && '' !== $this->password_hash();
	}

	public function is_open(): bool {
		return (bool) $this->settings->get_option( self::ENABLED ) && ! $this->problems();
	}

	/**
	 * Co brání příjmu přihlášek.
	 *
	 * @return string[]
	 */
	public function problems(): array {
		$problems = array();

		if ( ! $this->has_woocommerce() ) {
			$problems[] = __( 'Není zapnutý plugin WooCommerce, přes který se přihlášky platí.', 'kct' );
		}

		if ( ! $this->cipher->is_available() ) {
			$problems[] = __( 'Na serveru chybí rozšíření PHP openssl. Bez něj by se rodná čísla ukládala čitelně.', 'kct' );
		}

		// Klíč pro šifrování se skládá z nich, veřejně známý vzor by nic nechránil.
		if ( defined( 'AUTH_KEY' ) && 'put your unique phrase here' === AUTH_KEY ) {
			$problems[] = __( 'V souboru wp-config.php nejsou vyplněné bezpečnostní klíče.', 'kct' );
		}

		if ( '' === $this->password_hash() ) {
			$problems[] = __( 'Není nastavené heslo zpracovatelů.', 'kct' );
		}

		if ( ! $this->prices() ) {
			/* translators: %d: rok členství. */
			$problems[] = sprintf( __( 'Chybí ceník, který platí pro rok %d, nebo v něm některá částka chybí či není číslo.', 'kct' ), $this->year() );
		}

		if ( '' === $this->statutes_url() ) {
			$problems[] = __( 'Chybí odkaz na stanovy.', 'kct' );
		}

		if ( '' === get_privacy_policy_url() ) {
			$problems[] = __( 'V Nastavení → Soukromí není vybraná stránka se zásadami ochrany osobních údajů.', 'kct' );
		}

		return $problems;
	}

	/** @return array<string,string> Kategorie členství a jejich názvy. */
	public static function categories(): array {
		return array(
			Pricing::CHILD         => __( 'dítě', 'kct' ),
			Pricing::JUNIOR        => __( 'junior', 'kct' ),
			Pricing::ADULT         => __( 'dospělý', 'kct' ),
			Pricing::SENIOR        => __( 'senior', 'kct' ),
			Pricing::DISABLED      => __( 'ZdP', 'kct' ),
			Pricing::FAMILY_HEAD   => __( 'RZ plátce', 'kct' ),
			Pricing::FAMILY_MEMBER => __( 'RZ člen', 'kct' ),
		);
	}

	/** Pravidlo rodinného členství, jak ho čte člověk ve formuláři. */
	public static function family_rule(): string {
		return sprintf(
			/* translators: 1: kolik osob nad věkovou hranici smí být v rodině, 2: věková hranice. */
			__( 'Rodinu tvoří nejvýše %1$d lidé starší %2$d let a aspoň 1 člověk do %2$d let.', 'kct' ),
			Pricing::MAX_ADULTS,
			Pricing::JUNIOR_MAX_AGE
		);
	}

	/** Proč web chce rodné číslo; stejně to čte zájemce ve formuláři i další osoby v e-mailu. */
	public static function birth_number_notice(): string {
		return __( 'Rodné číslo potřebujeme pro evidenci členů KČT a registr sportu podle zákona o podpoře sportu. Po zápisu do evidence ho z webu smažeme.', 'kct' );
	}

	/** Rok, na který se teď přijímají přihlášky. */
	public function year(): int {
		return Pricing::year_for( wp_date( 'Y-m-d' ) );
	}

	/** @return array<string,float|null>|null Částky právě platného ceníku; null, když v něm něco chybí nebo není číslo. */
	public function prices(): ?array {
		$list   = Pricing::list_for( array_filter( (array) $this->settings->get_option( self::PRICE_LISTS, array() ), 'is_array' ), $this->year() );
		$prices = array();

		foreach ( array( ...array_keys( self::categories() ), Pricing::MAGAZINE ) as $category ) {
			$value               = $list[ $category ] ?? '';
			$prices[ $category ] = self::number( $value );

			// Překlep v nepovinné částce nesmí tiše znamenat, že se neuplatňuje.
			if ( null === $prices[ $category ] && ( '' !== $value || ! in_array( $category, Pricing::OPTIONAL, true ) ) ) {
				return null;
			}
		}

		return $prices;
	}

	public function statutes_url(): string {
		return esc_url_raw( (string) $this->settings->get_option( self::STATUTES_URL ) );
	}

	public function password_hash(): string {
		return (string) get_option( self::PASSWORD_OPTION, '' );
	}

	/** Volá se, jen když je příjem otevřený, tedy s vyplněným ceníkem. */
	public function pricing(): Pricing {
		return new Pricing( $this->year(), (array) $this->prices() );
	}

	/** Textové pole z nastavení jako číslo; „1 040“ i „62,5“ platí. Null pro prázdné i nesmysl. */
	private static function number( mixed $value ): ?float {
		$value = str_replace( array( ' ', "\xC2\xA0", ',' ), array( '', '', '.' ), is_scalar( $value ) ? (string) $value : '' );

		return is_numeric( $value ) && $value >= 0 ? (float) $value : null;
	}
}
