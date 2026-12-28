<?php

namespace Kct\Membership;

/**
 * Pohlaví člena. Předvyplní se z rodného čísla, ale vybírá si ho každý sám.
 */
final class Sex {
	const MALE        = 'm';
	const FEMALE      = 'f';
	const UNSPECIFIED = 'x';

	/** @return array<string,string> */
	public static function labels(): array {
		return array(
			self::MALE        => __( 'Muž', 'kct' ),
			self::FEMALE      => __( 'Žena', 'kct' ),
			self::UNSPECIFIED => __( 'Neuvedeno', 'kct' ),
		);
	}
}
