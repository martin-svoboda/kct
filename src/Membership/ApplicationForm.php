<?php

namespace Kct\Membership;

/**
 * Kontrola odeslané přihlášky.
 *
 * Chyby se vracejí pod cestou k poli (`persons.0.birth_number`), aby je skript
 * formuláře uměl ukázat přímo u něj. Souhlasy se stanovami a s rodným číslem se
 * dávají až na platební stránce, viz Features\Membership::check_consent().
 */
class ApplicationForm {
	const MAX_PERSONS  = 10;
	const GUARDIAN_AGE = 15;

	/** Pole adresy; každá osoba má svoji, další osoby ji můžou převzít od první. */
	const ADDRESS_FIELDS = array( 'street', 'house_number', 'orientation_number', 'city', 'city_part', 'postcode', 'country' );

	/** @var array<string,string> */
	private array $errors = array();

	/**
	 * @param array    $input     Údaje z formuláře.
	 * @param string[] $countries Kódy zemí, které jdou vybrat.
	 * @param string   $today     Dnešek jako Y-m-d.
	 *
	 * @return array{data:array,errors:array<string,string>}
	 */
	public function parse( array $input, array $countries, string $today ): array {
		$this->errors = array();

		$persons = array_slice( array_values( (array) ( $input['persons'] ?? array() ) ), 0, self::MAX_PERSONS );
		$persons = $persons ? $persons : array( array() );
		$data    = array(
			'persons'  => array(),
			'guardian' => $this->text( $input['guardian'] ?? '' ),
		);

		foreach ( $persons as $index => $person ) {
			$data['persons'][] = $this->person( (array) $person, $index, $countries, $today );
		}

		$first = array_intersect_key( $data['persons'][0], array_flip( self::ADDRESS_FIELDS ) );

		foreach ( $data['persons'] as $index => $person ) {
			if ( $person['same_address'] ) {
				$data['persons'][ $index ] = array_merge( $person, $first );
			}
		}

		$birth_date = $data['persons'][0]['birth_date'];

		if ( 1 === count( $persons ) && '' !== $birth_date && $birth_date > $this->years_before( $today, self::GUARDIAN_AGE ) ) {
			$this->require_value( 'guardian', $data['guardian'], __( 'Za dítě do 15 let podává přihlášku zákonný zástupce. Vyplňte jeho jméno.', 'kct' ) );
		} else {
			$data['guardian'] = '';
		}

		return array(
			'data'   => $data,
			'errors' => $this->errors,
		);
	}

	private function person( array $input, int $index, array $countries, string $today ): array {
		$path   = 'persons.' . $index . '.';
		$person = array(
			'title_before' => $this->text( $input['title_before'] ?? '' ),
			'first_name'   => $this->text( $input['first_name'] ?? '' ),
			'last_name'    => $this->text( $input['last_name'] ?? '' ),
			'title_after'  => $this->text( $input['title_after'] ?? '' ),
			'citizenship'  => $this->text( $input['citizenship'] ?? '' ),
			'birth_number' => '',
			'birth_date'   => '',
			'sex'          => $this->text( $input['sex'] ?? '' ),
			'disabled'     => true === ( $input['disabled'] ?? false ),
			'magazine'     => true === ( $input['magazine'] ?? false ),
			'email'        => sanitize_email( $this->text( $input['email'] ?? '' ) ),
			'phone'        => $this->text( $input['phone'] ?? '' ),
			// První osoba je plátce: rodina se tvoří kolem ní a adresu nemá od koho převzít.
			'family'       => $index > 0 && true === ( $input['family'] ?? false ),
			'same_address' => $index > 0 && true === ( $input['same_address'] ?? false ),
		);

		$this->require_value( $path . 'first_name', $person['first_name'], __( 'Vyplňte jméno.', 'kct' ) );
		$this->require_value( $path . 'last_name', $person['last_name'], __( 'Vyplňte příjmení.', 'kct' ) );

		if ( ! in_array( $person['citizenship'], $countries, true ) ) {
			$this->errors[ $path . 'citizenship' ] = __( 'Vyberte občanství.', 'kct' );
		}

		if ( ! array_key_exists( $person['sex'], Sex::labels() ) ) {
			$this->errors[ $path . 'sex' ] = __( 'Vyberte pohlaví.', 'kct' );
		}

		if ( ! is_email( $person['email'] ) ) {
			$this->errors[ $path . 'email' ] = __( 'Vyplňte platný e-mail.', 'kct' );
		}

		if ( '' !== $person['phone'] && ! \WC_Validation::is_phone( $person['phone'] ) ) {
			$this->errors[ $path . 'phone' ] = __( 'Telefon není platný.', 'kct' );
		}

		$birth   = $this->birth_number( $input, $path, $today );
		$address = $person['same_address']
			? array_fill_keys( self::ADDRESS_FIELDS, '' )
			: $this->address( $input, $path, $countries );

		return array_merge( $person, $birth, $address );
	}

	/** Hláška u neplatného rodného čísla; stejnou ukazuje i skript formuláře. */
	public static function birth_number_error(): string {
		return __( 'Rodné číslo není platné. Zkontrolujte, jestli v něm není překlep.', 'kct' );
	}

	private function birth_number( array $input, string $path, string $today ): array {
		$number = BirthNumber::parse( $this->text( $input['birth_number'] ?? '' ), $today );

		if ( null === $number ) {
			$this->errors[ $path . 'birth_number' ] = self::birth_number_error();

			return array();
		}

		return array(
			'birth_number' => $number->number(),
			'birth_date'   => $number->birth_date(),
		);
	}

	private function address( array $input, string $path, array $countries ): array {
		$address = array();

		foreach ( self::ADDRESS_FIELDS as $key ) {
			$address[ $key ] = $this->text( $input[ $key ] ?? '' );
		}

		$this->require_value( $path . 'street', $address['street'], __( 'Vyplňte ulici. Když obec ulice nemá, napište její název.', 'kct' ) );
		$this->require_value( $path . 'house_number', $address['house_number'], __( 'Vyplňte číslo popisné.', 'kct' ) );
		$this->require_value( $path . 'city', $address['city'], __( 'Vyplňte obec.', 'kct' ) );

		if ( ! in_array( $address['country'], $countries, true ) ) {
			$this->errors[ $path . 'country' ] = __( 'Vyberte zemi.', 'kct' );
		} elseif ( '' === $address['postcode'] || ! \WC_Validation::is_postcode( $address['postcode'], $address['country'] ) ) {
			$this->errors[ $path . 'postcode' ] = __( 'Vyplňte platné PSČ.', 'kct' );
		}

		return $address;
	}

	private function require_value( string $path, string $value, string $message ): void {
		if ( '' === $value ) {
			$this->errors[ $path ] = $message;
		}
	}

	private function text( mixed $value ): string {
		return is_scalar( $value ) ? mb_substr( trim( sanitize_text_field( (string) $value ) ), 0, 200 ) : '';
	}

	private function years_before( string $today, int $years ): string {
		return ( new \DateTimeImmutable( $today ) )->modify( '-' . $years . ' years' )->format( 'Y-m-d' );
	}
}
