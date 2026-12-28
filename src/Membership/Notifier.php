<?php

namespace Kct\Membership;

use Kct\Models\MembershipModel;
use WC_Order;

/**
 * Přístup k e-mailu zpracovatelů přes poštu WooCommerce.
 *
 * Samostatně proto, že ProcessorEmail existuje, až když si WooCommerce poštu
 * sestaví — vstříknout ho do služeb jako závislost nejde.
 */
class Notifier {
	// Tady, a ne v ProcessorEmail: tu nejde načíst, dokud WooCommerce poštu nesestaví.
	const EVENT_NEW       = 'new';
	const EVENT_PAID      = 'paid';
	const EVENT_UNPAID    = 'unpaid';
	const EVENT_UNHANDLED = 'unhandled';
	const EVENT_RETURNED  = 'returned';
	const EVENT_LATE      = 'late';

	/** @return string[] */
	public function recipients(): array {
		return $this->email()?->recipients() ?? array();
	}

	public function notify( string $event, MembershipModel $application, WC_Order $order, string $except = '' ): void {
		$this->email()?->notify( $event, $application, $order, $except );
	}

	private function email(): ?ProcessorEmail {
		return WC()->mailer()->get_emails()[ ProcessorEmail::KEY ] ?? null;
	}
}
