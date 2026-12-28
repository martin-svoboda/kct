<?php

namespace Kct\Membership;

/**
 * Rodné číslo: kontrola a to, co se z něj dá přečíst.
 *
 * Bez WordPressu, aby se dalo testovat obyčejným skriptem
 * (`tests/birth-number-test.php`).
 */
final class BirthNumber {
	private function __construct(
		private string $number,
		private string $birth_date,
		private string $sex
	) {
	}

	/**
	 * @param string $input Zápis s lomítkem i bez něj.
	 * @param string $today Dnešek jako Y-m-d; předává se kvůli testům.
	 *
	 * @return self|null Null, když číslo neplatí.
	 */
	public static function parse( string $input, string $today = '' ): ?self {
		$compact = preg_replace( '/(?:\s|\xC2\xA0)+/', '', $input );

		if ( ! preg_match( '/^(\d{2})(\d{2})(\d{2})\/?(\d{3,4})$/', (string) $compact, $m ) ) {
			return null;
		}

		$digits = $m[1] . $m[2] . $m[3] . $m[4];
		$short  = 9 === strlen( $digits );
		$yy     = (int) $m[1];

		// Devítimístná čísla se přidělovala do konce roku 1953.
		if ( $short && $yy > 53 ) {
			return null;
		}

		$year = $short || $yy >= 54 ? 1900 + $yy : 2000 + $yy;

		if ( ! $short && ! self::has_valid_checksum( $digits, $year ) ) {
			return null;
		}

		$month = (int) $m[2];
		$sex   = Sex::MALE;

		if ( $month > 50 ) {
			$month -= 50;
			$sex    = Sex::FEMALE;
		}

		// Od roku 2004 se při vyčerpání čísel pro jeden den přičítá k měsíci 20.
		if ( $month > 20 && $year >= 2004 ) {
			$month -= 20;
		}

		if ( ! checkdate( $month, (int) $m[3], $year ) ) {
			return null;
		}

		$birth_date = sprintf( '%04d-%02d-%02d', $year, $month, (int) $m[3] );

		if ( $birth_date > ( '' === $today ? gmdate( 'Y-m-d' ) : $today ) ) {
			return null;
		}

		return new self( substr( $digits, 0, 6 ) . '/' . substr( $digits, 6 ), $birth_date, $sex );
	}

	/** Jednotný zápis s lomítkem. */
	public function number(): string {
		return $this->number;
	}

	/** Datum narození jako Y-m-d. */
	public function birth_date(): string {
		return $this->birth_date;
	}

	/** Sex::MALE, nebo Sex::FEMALE. */
	public function sex(): string {
		return $this->sex;
	}

	/**
	 * Desetimístné číslo je dělitelné jedenácti. Do roku 1985 se přidělovala
	 * i čísla, kde zbytek po dělení prvních devíti číslic vyšel 10 a poslední
	 * číslice je proto nula.
	 */
	private static function has_valid_checksum( string $digits, int $year ): bool {
		$remainder = (int) substr( $digits, 0, 9 ) % 11;
		$check     = (int) $digits[9];

		return $remainder === $check || ( 10 === $remainder && 0 === $check && $year <= 1985 );
	}
}
