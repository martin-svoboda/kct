<?php

namespace Kct\Membership;

/**
 * Výpočet členského příspěvku — čistá logika, bez WordPressu.
 *
 * Rozhoduje věk dosažený v roce členství, ne věk ke dni podání přihlášky.
 * Tentýž výpočet dělá `assets/apps/membership-form/price.js` pro průběžné
 * zobrazení ceny; platí ale vždycky tenhle.
 */
final class Pricing {
	/** Sloupce ceníku. Kategorie určuje KČT, odbor vyplňuje jen částky. */
	const CHILD         = 'child';
	const JUNIOR        = 'junior';
	const ADULT         = 'adult';
	const SENIOR        = 'senior';
	const DISABLED      = 'disabled';
	const FAMILY_HEAD   = 'family_head';
	const FAMILY_MEMBER = 'family_member';
	const MAGAZINE      = 'magazine';

	/** Sloupce, které smí zůstat prázdné: ZdP pak platí podle věku a časopis se nenabízí. */
	const OPTIONAL = array( self::DISABLED, self::MAGAZINE );

	/** Do kolika let včetně kategorie platí. Starší než dospělý je senior. */
	const CHILD_MAX_AGE  = 18;
	const JUNIOR_MAX_AGE = 26;
	const ADULT_MAX_AGE  = 61;

	/** Kolik osob starších než junior může být v jedné rodině. */
	const MAX_ADULTS = 2;

	const ERROR_FAMILY = 'family';

	/**
	 * @param int                      $year   Rok členství.
	 * @param array<string,float|null> $prices Částka pro každý sloupec ceníku; null jen u nepovinných.
	 */
	public function __construct(
		private int $year,
		private array $prices
	) {
	}

	/** Od 1. prosince se přijímají členové na další rok. */
	public static function year_for( string $today ): int {
		return (int) substr( $today, 0, 4 ) + ( '12' === substr( $today, 5, 2 ) ? 1 : 0 );
	}

	/**
	 * Ceník s nejvyšším rokem, který už platí.
	 *
	 * @param array $lists Ceníky z nastavení; `year` je rok, od kterého platí.
	 */
	public static function list_for( array $lists, int $year ): array {
		$current = array();

		foreach ( $lists as $list ) {
			$from = (int) ( $list['year'] ?? 0 );

			if ( $from > 0 && $from <= $year && $from > (int) ( $current['year'] ?? 0 ) ) {
				$current = $list;
			}
		}

		return $current;
	}

	public function has_magazine(): bool {
		return null !== $this->prices[ self::MAGAZINE ];
	}

	/**
	 * @param array $persons Osoby: `birth_date` (Y-m-d), `disabled`, `magazine` a `family` (bool).
	 *                       První je plátce; do rodiny patří, jakmile do ní patří někdo další.
	 *
	 * @return array{lines:array,total:float,error:string} Řádek má `person` (pořadí
	 *         osoby), `type` (sloupec ceníku) a `amount`.
	 */
	public function quote( array $persons ): array {
		$persons = array_values( $persons );
		$lines   = array();
		$family  = array_keys( array_filter( $persons, static fn( array $person ): bool => ! empty( $person['family'] ) ) );
		$family  = $family ? array_unique( array_merge( array( 0 ), $family ) ) : array();

		if ( $family && ! $this->is_family( array_intersect_key( $persons, array_flip( $family ) ) ) ) {
			return $this->result( array(), self::ERROR_FAMILY );
		}

		foreach ( $persons as $index => $person ) {
			if ( in_array( $index, $family, true ) ) {
				$type = 0 === $index ? self::FAMILY_HEAD : self::FAMILY_MEMBER;
			} else {
				$type = $this->category( $person );
			}

			$lines[] = array(
				'person' => $index,
				'type'   => $type,
				'amount' => $this->prices[ $type ],
			);

			if ( $this->has_magazine() && ! empty( $person['magazine'] ) ) {
				$lines[] = array(
					'person' => $index,
					'type'   => self::MAGAZINE,
					'amount' => $this->prices[ self::MAGAZINE ],
				);
			}
		}

		return $this->result( $lines );
	}

	private function is_family( array $persons ): bool {
		$adults = count( array_filter( $persons, fn( array $person ): bool => $this->age( $person ) > self::JUNIOR_MAX_AGE ) );

		return $adults <= self::MAX_ADULTS && count( $persons ) > $adults;
	}

	private function category( array $person ): string {
		$age = $this->age( $person );

		if ( $age <= self::CHILD_MAX_AGE ) {
			$category = self::CHILD;
		} elseif ( $age <= self::JUNIOR_MAX_AGE ) {
			$category = self::JUNIOR;
		} elseif ( $age <= self::ADULT_MAX_AGE ) {
			$category = self::ADULT;
		} else {
			$category = self::SENIOR;
		}

		// ZdP je sleva: dítě s průkazem nesmí zaplatit víc než dítě bez něj.
		$has_discount = ! empty( $person['disabled'] )
			&& null !== $this->prices[ self::DISABLED ]
			&& $this->prices[ self::DISABLED ] < $this->prices[ $category ];

		return $has_discount ? self::DISABLED : $category;
	}

	private function age( array $person ): int {
		return $this->year - (int) substr( (string) $person['birth_date'], 0, 4 );
	}

	private function result( array $lines, string $error = '' ): array {
		return array(
			'lines' => $lines,
			'total' => (float) array_sum( array_column( $lines, 'amount' ) ),
			'error' => $error,
		);
	}
}
