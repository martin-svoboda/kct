<?php

namespace Kct\Membership;

/**
 * Stav zpracování přihlášky. Se stavem platby nesouvisí — ten patří objednávce.
 */
final class State {
	const NEW        = 'new';
	const REGISTERED = 'registered';
	const CANCELLED  = 'cancelled';

	/** @return array<string,string> */
	public static function labels(): array {
		return array(
			self::NEW        => __( 'Čeká na zápis', 'kct' ),
			self::REGISTERED => __( 'Zapsáno v evidenci', 'kct' ),
			self::CANCELLED  => __( 'Zrušeno', 'kct' ),
		);
	}
}
