<?php

namespace Kct\Membership;

use Kct\Features\Membership;
use Kct\Shop\TransferPayment;
use KctDeps\Wpify\Template\WordPressTemplate;
use WC_Order;

/**
 * Stránka po zaplacení přihlášky: platební údaje s QR kódem, co bude dál a
 * shrnutí přihlášky.
 *
 * Šablonu obchodu nepřepisuje. Výpis objednávky a bankovní spojení obchodu
 * u přihlášek vypíná a místo nich vykreslí vlastní šablonu; potvrzení obchodu
 * a přehled objednávky schovává styl. Ostatní objednávky kreslí
 * Shop\ThankYouPage.
 */
class ThankYouPage {
	public function __construct(
		private Applications $applications,
		private CustomerEmails $customer_emails,
		private TransferPayment $payment,
		private WordPressTemplate $template
	) {
	}

	/** Volá se z Features\Membership, jen když je WooCommerce zapnutý. */
	public function setup(): void {
		add_action( 'woocommerce_before_thankyou', array( $this, 'render' ), 5 );
		add_filter( 'wpify_woo_qr_payment_details', array( $this, 'qr_message' ), 10, 2 );
	}

	public function render( int $order_id ): void {
		$order = wc_get_order( $order_id );

		if ( ! OrderFactory::is_membership( $order ) ) {
			return;
		}

		// Obojí nahrazuje šablona níž.
		remove_action( 'woocommerce_thankyou', 'woocommerce_order_details_table' );
		$gateways = WC()->payment_gateways()->payment_gateways();

		if ( isset( $gateways[ TransferPayment::METHOD ] ) ) {
			remove_action( 'woocommerce_thankyou_' . TransferPayment::METHOD, array( $gateways[ TransferPayment::METHOD ], 'thankyou_page' ) );
		}

		$text     = $this->customer_emails->text( $order ) ?? array(
			'heading'    => __( 'Vaši přihlášku máme', 'kct' ),
			'paragraphs' => array(),
		);
		$awaiting = $this->payment->awaits( $order );

		$this->template->print(
			'membership/page-head',
			null,
			array(
				/* translators: %s: číslo objednávky. */
				'eyebrow' => sprintf( __( 'Přihláška č. %s', 'kct' ), $order->get_order_number() ),
				'title'   => $text['heading'],
				// Při čekání na platbu říká zbytek odstavců blok „Co bude dál“.
				'lead'    => $awaiting ? array_slice( $text['paragraphs'], 0, 1 ) : $text['paragraphs'],
				'done'    => true,
			)
		);
		$this->template->print( 'membership/steps', null, array( 'current' => Membership::STEP_DONE ) );

		if ( $awaiting ) {
			$this->template->print(
				'shop/transfer-payment',
				null,
				array(
					'rows' => $this->payment_rows( $order ),
					'qr'   => $this->payment->qr( $order ),
				)
			);
			$this->template->print( 'membership/done' );
		}

		$this->template->print(
			'shop/order-lines',
			null,
			array(
				'id'    => 'kct-membership-summary-title',
				'title' => __( 'Shrnutí přihlášky', 'kct' ),
				'lines' => self::lines( $order ),
				'total' => $order->get_formatted_order_total(),
			)
		);
	}

	/**
	 * Zpráva pro příjemce v QR kódu stejná jako v platebních údajích na stránce.
	 *
	 * @param mixed $details
	 * @param mixed $order
	 *
	 * @return mixed
	 */
	public function qr_message( $details, $order ) {
		$message = is_array( $details ) && $order instanceof WC_Order ? $this->message( $order ) : '';

		if ( '' !== $message ) {
			$details['note'] = $message;
		}

		return $details;
	}

	/**
	 * Platební údaje obchodu a k nim zpráva pro příjemce.
	 *
	 * @return array<int, array{label:string, value:string, copy:string}>
	 */
	private function payment_rows( WC_Order $order ): array {
		$rows    = $this->payment->rows( $order );
		$message = $this->message( $order );

		if ( '' !== $message ) {
			$rows[] = array(
				'label' => __( 'Zpráva pro příjemce', 'kct' ),
				'value' => $message,
				'copy'  => '',
			);
		}

		return $rows;
	}

	/** Zpráva pro příjemce platby, třeba „Členství KČT 2027“. Bez přihlášky prázdná. */
	private function message( WC_Order $order ): string {
		$application = $this->applications->find_by_order( $order );

		/* translators: %d: rok členství. */
		return $application ? sprintf( __( 'Členství KČT %d', 'kct' ), $application->year ) : '';
	}

	/**
	 * Řádky shrnutí: jméno člověka zvlášť od položky.
	 *
	 * @return array<int, array{name:string, detail:string, amount:string}>
	 */
	public static function lines( WC_Order $order ): array {
		$lines = array();

		foreach ( $order->get_items() as $item ) {
			$lines[] = OrderFactory::item_parts( $item->get_name() ) + array( 'amount' => $order->get_formatted_line_subtotal( $item ) );
		}

		return $lines;
	}
}
