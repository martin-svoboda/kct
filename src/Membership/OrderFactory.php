<?php

namespace Kct\Membership;

use WC_Order;
use WC_Order_Item_Product;
use WP_Error;

/**
 * Objednávka WooCommerce z členské přihlášky.
 *
 * Do objednávky jde jen to, co je potřeba k platbě. Rodné číslo, datum narození
 * ani zdravotní postižení v ní být nesmí — zůstává v databázi a zálohách i po
 * zapsání člena a posílá se e-mailem.
 */
class OrderFactory {
	const CREATED_VIA = 'kct_membership';

	public function __construct( private Config $config ) {
	}

	/**
	 * Rozdělí název položky z label() na jméno člověka a samotnou položku:
	 * „Členský příspěvek 2027, dospělý – Jana Dvořáková“. Jméno je za
	 * poslední pomlčkou; bez ní zůstane prázdné.
	 *
	 * @return array{name:string, detail:string}
	 */
	public static function item_parts( string $label ): array {
		$parts = explode( ' – ', $label );
		$name  = count( $parts ) > 1 ? array_pop( $parts ) : '';

		return array(
			'name'   => $name,
			'detail' => implode( ' – ', $parts ),
		);
	}

	/** Jestli jde o objednávku z členské přihlášky. Háky WooCommerce předávají i něco jiného než objednávku. */
	public static function is_membership( mixed $order ): bool {
		return $order instanceof WC_Order && self::CREATED_VIA === $order->get_created_via();
	}

	/**
	 * Způsob platby pro zpracovatele, ať ví, kde platbu hledat. Název metody je
	 * ten, který plátce viděl při placení.
	 *
	 * @return string Prázdný řetězec, když není co hledat, třeba u členství zdarma.
	 */
	public static function payment_method( WC_Order $order ): string {
		$title = wp_strip_all_tags( $order->get_payment_method_title() );

		if ( '' === $title && $order->needs_payment() ) {
			return __( 'plátce ho zatím nevybral', 'kct' );
		}

		return $title;
	}

	/**
	 * @param array $data  Údaje z ApplicationForm.
	 * @param array $quote Výsledek Pricing::quote().
	 */
	public function create( array $data, array $quote ): WC_Order|WP_Error {
		$order = wc_create_order(
			array(
				'customer_id' => 0,
				'created_via' => self::CREATED_VIA,
			)
		);

		if ( is_wp_error( $order ) ) {
			return $order;
		}

		$order->set_address( $this->address( $data ), 'billing' );

		foreach ( $quote['lines'] as $line ) {
			$order->add_item( $this->item( $line, $data['persons'][ $line['person'] ] ) );
		}

		// Členský příspěvek není předmětem daně, proto bez výpočtu DPH.
		$order->calculate_totals( false );

		return $order;
	}

	/** Fakturační údaje plátce, tedy první osoby. */
	private function address( array $data ): array {
		$person = $data['persons'][0];
		$number = implode( '/', array_filter( array( $person['house_number'], $person['orientation_number'] ) ) );

		return array(
			'first_name' => $person['first_name'],
			'last_name'  => $person['last_name'],
			'address_1'  => trim( $person['street'] . ' ' . $number ),
			'address_2'  => $person['city_part'],
			'city'       => $person['city'],
			'postcode'   => $person['postcode'],
			'country'    => $person['country'],
			'email'      => $person['email'],
			'phone'      => $person['phone'],
		);
	}

	/**
	 * Položka bez navázaného produktu. Platební stránka i e-maily ji vypíšou
	 * jako každou jinou a v obchodě kvůli ní nemusí existovat skrytý produkt.
	 */
	private function item( array $line, array $person ): WC_Order_Item_Product {
		$item = new WC_Order_Item_Product();
		$item->set_name( $this->label( $line, trim( $person['first_name'] . ' ' . $person['last_name'] ) ) );
		$item->set_quantity( 1 );
		$item->set_subtotal( $line['amount'] );
		$item->set_total( $line['amount'] );

		return $item;
	}

	private function label( array $line, string $name ): string {
		$year = $this->config->year();

		switch ( $line['type'] ) {
			case Pricing::MAGAZINE:
				/* translators: 1: rok, 2: jméno člena. */
				return sprintf( __( 'Předplatné časopisu Turista %1$d – %2$s', 'kct' ), $year, $name );
			case Pricing::FAMILY_HEAD:
				/* translators: 1: rok, 2: jméno člena. */
				return sprintf( __( 'Členský příspěvek %1$d, rodina, plátce – %2$s', 'kct' ), $year, $name );
			case Pricing::FAMILY_MEMBER:
				/* translators: 1: rok, 2: jméno člena. */
				return sprintf( __( 'Členský příspěvek %1$d, rodina, člen – %2$s', 'kct' ), $year, $name );
			case Pricing::DISABLED:
				// Údaj o zdraví je v přihlášce zašifrovaný, do objednávky a e-mailů nesmí.
				/* translators: 1: rok, 2: jméno člena. */
				return sprintf( __( 'Členský příspěvek %1$d – %2$s', 'kct' ), $year, $name );
		}

		/* translators: 1: rok, 2: věková kategorie, 3: jméno člena. */
		return sprintf( __( 'Členský příspěvek %1$d, %2$s – %3$s', 'kct' ), $year, Config::categories()[ $line['type'] ], $name );
	}
}
