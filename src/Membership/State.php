<?php

namespace Kct\Membership;

/**
 * Stav zpracování přihlášky. Jestli je zaplaceno, ví objednávka; její stav po
 * zaplacení se naopak řídí tímhle, viz Applications::paid_status().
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
