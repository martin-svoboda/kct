<?php

namespace Kct\Shop;

use KctDeps\Wpify\PluginUtils\PluginUtils;
use WC_Order;

/**
 * Platba převodem na děkovací stránce: řádky platebních údajů, QR kód
 * z pluginu WPify Woo a tlačítka „Kopírovat“. Sdílí ji děkovací stránka
 * obchodu (Shop\ThankYouPage) i přihlášky (Membership\ThankYouPage).
 * K bankovnímu spojení v e-mailech doplňuje variabilní symbol.
 */
class TransferPayment {
	/** Platba převodem; jen u ní má smysl vypsat číslo účtu a QR kód. */
	const METHOD = 'bacs';

	/** QR kód vykresluje plugin WPify Woo, pokud ho web má. */
	const QR_ACTION = 'wpify_woo_render_qr_code';

	/** Skript tlačítek „Kopírovat“. */
	const SCRIPT = 'kct-transfer-copy';

	/** Právě se vykresluje QR kód do vlastní šablony, ne na výchozí místo pluginu. */
	private bool $rendering_qr = false;

	public function __construct(
		private PluginUtils $utils
	) {
	}

	/** Volá se z Features\Shop, jen když je WooCommerce zapnutý. */
	public function setup(): void {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_script' ) );
		add_filter( 'wpify_woo_skip_qr_payment', array( $this, 'skip_default_qr' ) );
		add_filter( 'woocommerce_bacs_account_fields', array( $this, 'add_symbol' ), 10, 2 );
	}

	public function enqueue_script(): void {
		if ( ! is_wc_endpoint_url( 'order-received' ) ) {
			return;
		}

		$info_path = $this->utils->get_plugin_path( 'build/transfer-copy.asset.php' );
		$info      = file_exists( $info_path ) ? require $info_path : array(
			'dependencies' => array(),
			'version'      => null,
		);

		wp_enqueue_script( self::SCRIPT, $this->utils->get_plugin_url( 'build/transfer-copy.js' ), $info['dependencies'], $info['version'], true );
	}

	/**
	 * Výchozí QR kód pluginu na děkovací stránce vynechá, vykreslí se
	 * v platebních údajích. E-mailů se to netýká.
	 *
	 * @param mixed $skip
	 */
	public function skip_default_qr( $skip ): bool {
		return (bool) $skip || ( ! $this->rendering_qr && is_wc_endpoint_url( 'order-received' ) );
	}

	/**
	 * Variabilní symbol k bankovnímu spojení v e-mailech, WooCommerce tam
	 * vypisuje jen účet.
	 *
	 * @param array<string, array{label:string, value:string}> $fields
	 * @param int                                              $order_id
	 */
	public function add_symbol( array $fields, $order_id ): array {
		$order = wc_get_order( $order_id );

		if ( $order instanceof WC_Order ) {
			$fields['variable_symbol'] = array(
				'label' => __( 'Variabilní symbol', 'kct' ),
				'value' => $this->symbol( $order ),
			);
		}

		return $fields;
	}

	/** Obchod žádá číslo objednávky jako variabilní symbol, ten má jen číslice. */
	private function symbol( WC_Order $order ): string {
		return (string) preg_replace( '/\D/', '', (string) $order->get_order_number() );
	}

	/** Objednávka placená převodem, která na platbu ještě čeká. */
	public function awaits( WC_Order $order ): bool {
		return self::METHOD === $order->get_payment_method()
			&& ! $order->is_paid()
			&& $order->has_status( array( 'on-hold', 'pending' ) );
	}

	/**
	 * Řádky platebních údajů: částka, účty obchodu a variabilní symbol.
	 * `copy` je hodnota pro schránku, prázdná u řádku bez tlačítka.
	 *
	 * @return array<int, array{label:string, value:string, copy:string}>
	 */
	public function rows( WC_Order $order ): array {
		$rows = array(
			array(
				'label' => __( 'Částka', 'kct' ),
				'value' => wp_strip_all_tags( $order->get_formatted_order_total() ),
				'copy'  => wc_format_localized_decimal( $order->get_total() ),
			),
		);

		$gateways = WC()->payment_gateways()->payment_gateways();
		$accounts = isset( $gateways[ self::METHOD ] ) ? (array) $gateways[ self::METHOD ]->account_details : array();

		foreach ( $accounts as $account ) {
			$number = $account['account_number'] ?? '';
			$label  = __( 'Číslo účtu', 'kct' );

			if ( '' === $number ) {
				$number = $account['iban'] ?? '';
				$label  = __( 'IBAN', 'kct' );
			}

			if ( '' === $number ) {
				continue;
			}

			// Víc účtů obchod nabízí na výběr, každý pak potřebuje své jméno.
			if ( count( $accounts ) > 1 && ! empty( $account['account_name'] ) ) {
				$label .= ' – ' . $account['account_name'];
			}

			$rows[] = array(
				'label' => $label,
				'value' => $number,
				'copy'  => $number,
			);
		}

		$symbol = $this->symbol( $order );
		$rows[] = array(
			'label' => __( 'Variabilní symbol', 'kct' ),
			'value' => $symbol,
			'copy'  => $symbol,
		);

		return $rows;
	}

	/** Jestli web umí QR platbu (plugin WPify Woo). */
	public static function has_qr(): bool {
		return (bool) has_action( self::QR_ACTION );
	}

	/** QR kód z pluginu WPify Woo, bez něj prázdný řetězec. */
	public function qr( WC_Order $order ): string {
		if ( ! self::has_qr() ) {
			return '';
		}

		$this->rendering_qr = true;
		ob_start();
		do_action( self::QR_ACTION, $order );
		$this->rendering_qr = false;

		return trim( (string) ob_get_clean() );
	}
}
