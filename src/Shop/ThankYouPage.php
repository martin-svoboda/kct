<?php

namespace Kct\Shop;

use Kct\Membership\OrderFactory;
use KctDeps\Wpify\Template\WordPressTemplate;
use WC_Order;

/**
 * Děkovací stránka obchodu ve vzhledu děkovací stránky přihlášky: hlavička
 * s číslem objednávky, platební údaje převodu s QR kódem, souhrn a adresy.
 *
 * Šablonu obchodu nepřepisuje. Výpis objednávky a bankovní spojení obchodu
 * vypíná a místo nich vykreslí vlastní šablony; potvrzení obchodu a přehled
 * objednávky schovává styl. Přihlášky kreslí Membership\ThankYouPage.
 */
class ThankYouPage {
	public function __construct(
		private TransferPayment $payment,
		private WordPressTemplate $template
	) {
	}

	/** Volá se z Features\Shop, jen když je WooCommerce zapnutý. */
	public function setup(): void {
		$this->payment->setup();
		add_action( 'woocommerce_before_thankyou', array( $this, 'render' ), 5 );
	}

	public function render( int $order_id ): void {
		$order = wc_get_order( $order_id );

		// Nezdařenou platbu nechává na obchodu, ten nabídne zaplatit znovu.
		if ( ! $order instanceof WC_Order || OrderFactory::is_membership( $order ) || $order->has_status( 'failed' ) ) {
			return;
		}

		// Obojí nahrazují šablony níž.
		remove_action( 'woocommerce_thankyou', 'woocommerce_order_details_table' );
		$gateways = WC()->payment_gateways()->payment_gateways();

		if ( isset( $gateways[ TransferPayment::METHOD ] ) ) {
			remove_action( 'woocommerce_thankyou_' . TransferPayment::METHOD, array( $gateways[ TransferPayment::METHOD ], 'thankyou_page' ) );
		}

		$this->template->print(
			'membership/page-head',
			null,
			array(
				'eyebrow' => __( 'Order number:', 'woocommerce' ) . ' ' . $order->get_order_number(),
				// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce hook.
				'title'   => wp_strip_all_tags( apply_filters( 'woocommerce_thankyou_order_received_text', __( 'Thank you. Your order has been received.', 'woocommerce' ), $order ) ),
				'done'    => true,
			)
		);

		if ( $this->payment->awaits( $order ) ) {
			$this->template->print(
				'shop/transfer-payment',
				null,
				array(
					'rows' => $this->payment->rows( $order ),
					'qr'   => $this->payment->qr( $order ),
				)
			);
		}

		$this->template->print(
			'shop/order-received',
			null,
			array(
				'summary'   => $this->template->render(
					'shop/order-lines',
					null,
					array(
						'id'    => 'kct-order-summary-title',
						'title' => __( 'Order details', 'woocommerce' ),
						'lines' => $this->lines( $order ),
						'total' => $order->get_formatted_order_total(),
					)
				),
				'addresses' => $this->addresses( $order ),
				'downloads' => $this->downloads( $order ),
			)
		);
	}

	/**
	 * Položky („Tričko · Velikost: M · × 1“), pak řádky součtů obchodu
	 * kromě celkové ceny, kterou šablona píše zvlášť, a poznámka zákazníka.
	 *
	 * @return array<int, array{name:string, detail:string, amount:string}>
	 */
	private function lines( WC_Order $order ): array {
		$lines = array();

		foreach ( $order->get_items() as $item ) {
			$meta = wp_strip_all_tags(
				wc_display_item_meta(
					$item,
					array(
						'before'    => '',
						'after'     => '',
						'separator' => ', ',
						'echo'      => false,
						'autop'     => false,
					)
				)
			);

			$lines[] = array(
				'name'   => $item->get_name(),
				'detail' => implode( ' · ', array_filter( array( $meta, '× ' . $item->get_quantity() ) ) ),
				'amount' => $order->get_formatted_line_subtotal( $item ),
			);
		}

		foreach ( $order->get_order_item_totals() as $key => $total ) {
			if ( 'order_total' === $key ) {
				continue;
			}

			$lines[] = array(
				'name'   => '',
				'detail' => wp_strip_all_tags( $total['label'] ),
				'amount' => $total['value'],
			);
		}

		if ( $order->get_customer_note() ) {
			$lines[] = array(
				'name'   => '',
				'detail' => __( 'Note:', 'woocommerce' ) . ' ' . $order->get_customer_note(),
				'amount' => '',
			);
		}

		return $lines;
	}

	/**
	 * Fakturační adresa s e-mailem a telefonem a doručovací adresa, pokud ji
	 * objednávka má, jako ve výpisu objednávky obchodu.
	 *
	 * @return array<int, array{title:string, html:string}>
	 */
	private function addresses( WC_Order $order ): array {
		$billing = array_filter(
			array(
				$order->get_formatted_billing_address( '' ),
				esc_html( $order->get_billing_email() ),
				esc_html( $order->get_billing_phone() ),
			)
		);

		$addresses = array(
			array(
				'title' => __( 'Billing address', 'woocommerce' ),
				'html'  => implode( '<br>', $billing ),
			),
		);

		$shipping = wc_ship_to_billing_address_only() || ! $order->needs_shipping_address() ? '' : $order->get_formatted_shipping_address( '' );

		if ( '' !== $shipping ) {
			$addresses[] = array(
				'title' => __( 'Shipping address', 'woocommerce' ),
				'html'  => $shipping,
			);
		}

		return $addresses;
	}

	/** Soubory ke stažení šablonou obchodu, jako ve výpisu objednávky. */
	private function downloads( WC_Order $order ): string {
		if ( ! $order->has_downloadable_item() || ! $order->is_download_permitted() ) {
			return '';
		}

		ob_start();
		wc_get_template(
			'order/order-downloads.php',
			array(
				'downloads'  => $order->get_downloadable_items(),
				'show_title' => true,
			)
		);

		return (string) ob_get_clean();
	}
}
