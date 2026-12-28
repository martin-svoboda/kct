<?php

namespace Kct\Membership;

use WC_Email;
use WC_Order;

/**
 * Texty e-mailů, které WooCommerce posílá zájemci o členství.
 *
 * Obchod v nich mluví o zboží na cestě, proto u členských přihlášek dostanou
 * vlastní předmět, nadpis a úvod. Kdy a komu odejdou, dál rozhoduje WooCommerce
 * a výpis objednávky s platebními údaji a QR kódem zůstává jeho. Ostatních
 * objednávek se to netýká.
 *
 * Text se řídí stavem objednávky, ne druhem e-mailu: „Podrobnosti objednávky“
 * se dají poslat znovu v kterékoli chvíli.
 */
class CustomerEmails {
	const TEMPLATE       = 'emails/membership-customer.php';
	const TEMPLATE_PLAIN = 'emails/plain/membership-customer.php';

	/** Upozornění obchodu na novou objednávku. */
	const ADMIN_EMAIL = 'new_order';

	/** E-maily WooCommerce, jejichž znění se u přihlášek nahrazuje, a jejich šablony. */
	private const TEMPLATES = array(
		'customer_on_hold_order'            => 'customer-on-hold-order.php',
		'customer_processing_order'         => 'customer-processing-order.php',
		'customer_completed_order'          => 'customer-completed-order.php',
		'customer_invoice'                  => 'customer-invoice.php',
		'customer_failed_order'             => 'customer-failed-order.php',
		'customer_cancelled_order'          => 'customer-cancelled-order.php',
		'customer_refunded_order'           => 'customer-refunded-order.php',
		'customer_partially_refunded_order' => 'customer-refunded-order.php',
	);

	public function __construct( private Applications $applications ) {
	}

	/** Volá se z Features\Membership, jen když je WooCommerce zapnutý. */
	public function setup(): void {
		foreach ( array_keys( self::TEMPLATES ) as $id ) {
			add_filter( 'woocommerce_email_subject_' . $id, array( $this, 'subject' ), 10, 3 );
			add_filter( 'woocommerce_email_heading_' . $id, array( $this, 'heading' ), 10, 3 );
		}

		// Zaplacená objednávka má u tohohle e-mailu vlastní filtry.
		add_filter( 'woocommerce_email_subject_customer_invoice_paid', array( $this, 'subject' ), 10, 3 );
		add_filter( 'woocommerce_email_heading_customer_invoice_paid', array( $this, 'heading' ), 10, 3 );

		add_filter( 'woocommerce_email_enabled_customer_completed_order', array( $this, 'skip_completed' ), 10, 2 );
		add_filter( 'wc_get_template', array( $this, 'template' ), 10, 3 );
		add_action( 'woocommerce_email_before_order_table', array( $this, 'intro' ), 5, 4 );

		add_filter( 'woocommerce_email_subject_' . self::ADMIN_EMAIL, array( $this, 'admin_subject' ), 10, 2 );
		add_filter( 'woocommerce_email_heading_' . self::ADMIN_EMAIL, array( $this, 'admin_heading' ), 10, 2 );
		add_filter( 'woocommerce_email_additional_content_' . self::ADMIN_EMAIL, array( $this, 'admin_closing' ), 10, 2 );
	}

	/**
	 * @param string        $subject
	 * @param mixed         $order   V náhledu nastavení tu objednávka být nemusí.
	 * @param WC_Email|null $email
	 */
	public function subject( $subject, $order, $email = null ): string {
		$text = OrderFactory::is_membership( $order ) ? $this->text( $order, $email ) : null;

		/* translators: %s: čeho se zpráva týká, třeba „platba dorazila“. */
		return $text ? sprintf( __( 'Přihláška do KČT: %s', 'kct' ), $text['topic'] ) : (string) $subject;
	}

	/**
	 * @param string        $heading
	 * @param mixed         $order
	 * @param WC_Email|null $email
	 */
	public function heading( $heading, $order, $email = null ): string {
		$text = OrderFactory::is_membership( $order ) ? $this->text( $order, $email ) : null;

		return $text ? $text['heading'] : (string) $heading;
	}

	/**
	 * Dokončení objednávky znamená zápis do evidence a tu plátci oznámí průkaz,
	 * který posílá přímo evidence. O platbě se dozvěděl už dřív.
	 *
	 * @param bool  $enabled
	 * @param mixed $order   V nastavení e-mailů tu objednávka není.
	 */
	public function skip_completed( $enabled, $order = null ): bool {
		return $enabled && ! OrderFactory::is_membership( $order );
	}

	/**
	 * Podstrčí šablonu s texty pro přihlášku.
	 *
	 * @param string $template Cesta, kterou našlo WooCommerce.
	 * @param string $name     Název šablony, třeba „emails/customer-invoice.php“.
	 * @param array  $args     Proměnné šablony.
	 */
	public function template( $template, $name, $args ): string {
		$order = $args['order'] ?? null;
		$email = $args['email'] ?? null;

		if (
			! $email instanceof WC_Email
			|| ! isset( self::TEMPLATES[ $email->id ] )
			|| basename( $name ) !== self::TEMPLATES[ $email->id ]
			|| ! OrderFactory::is_membership( $order )
			|| ! $this->text( $order, $email )
		) {
			return (string) $template;
		}

		return dirname( __DIR__, 2 ) . '/templates/' . ( empty( $args['plain_text'] ) ? self::TEMPLATE : self::TEMPLATE_PLAIN );
	}

	/**
	 * Úvodní odstavce nad platebními údaji a výpisem objednávky.
	 *
	 * @param WC_Order      $order
	 * @param bool          $sent_to_admin
	 * @param bool          $plain_text
	 * @param WC_Email|null $email
	 */
	public function intro( $order, $sent_to_admin, $plain_text, $email = null ): void {
		if ( $sent_to_admin || ! $email instanceof WC_Email || ! isset( self::TEMPLATES[ $email->id ] ) || ! OrderFactory::is_membership( $order ) ) {
			return;
		}

		foreach ( $this->text( $order, $email )['paragraphs'] ?? array() as $paragraph ) {
			echo $plain_text ? esc_html( $paragraph ) . "\n\n" : '<p>' . esc_html( $paragraph ) . '</p>';
		}

		if ( ! $order->needs_payment() ) {
			return;
		}

		$label = __( 'Zaplatit členství', 'kct' );
		$url   = $order->get_checkout_payment_url();

		echo $plain_text
			? esc_html( $label ) . ': ' . esc_url_raw( $url ) . "\n\n"
			: '<p><a class="button" href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a></p>';
	}

	/**
	 * @param string $subject
	 * @param mixed  $order
	 */
	public function admin_subject( $subject, $order ): string {
		return OrderFactory::is_membership( $order )
			/* translators: 1: název webu, 2: číslo objednávky. */
			? sprintf( __( '[%1$s] Objednávka členství č. %2$s', 'kct' ), wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ), $order->get_order_number() )
			: (string) $subject;
	}

	/**
	 * @param string $heading
	 * @param mixed  $order
	 */
	public function admin_heading( $heading, $order ): string {
		return OrderFactory::is_membership( $order ) ? __( 'Objednávka členství', 'kct' ) : (string) $heading;
	}

	/**
	 * Místo gratulace k prodeji.
	 *
	 * @param string $content
	 * @param mixed  $order
	 */
	public function admin_closing( $content, $order ): string {
		return OrderFactory::is_membership( $order )
			? __( 'Vznikla z členské přihlášky. Platbu a zápis člena vyřídí zpracovatelé přihlášek, dostali vlastní e-mail.', 'kct' )
			: (string) $content;
	}

	/**
	 * Co zájemci napsat. Stejné odstavce ukazuje i děkovací stránka.
	 *
	 * @return array{topic:string,heading:string,paragraphs:string[]}|null Null ve stavu, který přihlášky nepoužívají.
	 */
	public function text( WC_Order $order, ?WC_Email $email = null ): ?array {
		if ( $email && 'customer_partially_refunded_order' === $email->id ) {
			return array(
				'topic'      => __( 'vracíme část platby', 'kct' ),
				'heading'    => __( 'Vracíme vám část platby', 'kct' ),
				'paragraphs' => array( __( 'Část platby za členství v KČT vám vracíme. Částku najdete v přehledu.', 'kct' ) ),
			);
		}

		if ( $order->has_status( 'refunded' ) || ( $email && 'customer_refunded_order' === $email->id ) ) {
			return array(
				'topic'      => __( 'vracíme platbu', 'kct' ),
				'heading'    => __( 'Vracíme vám platbu', 'kct' ),
				'paragraphs' => array( __( 'Platbu za členství v KČT vám vracíme celou.', 'kct' ) ),
			);
		}

		if ( $order->has_status( 'cancelled' ) ) {
			return array(
				'topic'      => __( 'zrušena', 'kct' ),
				'heading'    => __( 'Přihláška je zrušená', 'kct' ),
				'paragraphs' => $order->get_date_paid()
					? array( __( 'Vaši přihlášku k členství v KČT jsme zrušili. Kvůli vrácení platby se nám prosím ozvěte.', 'kct' ) )
					: array(
						__( 'Vaši přihlášku k členství v KČT jsme zrušili. Platbu k ní neevidujeme, a pokud jste ji ještě neposlali, už ji neposílejte.', 'kct' ),
						__( 'Jestli jste už zaplatili, ozvěte se nám. Pokud o členství stojíte dál, vyplňte prosím přihlášku znovu.', 'kct' ),
					),
			);
		}

		if ( $order->has_status( 'failed' ) ) {
			return array(
				'topic'      => __( 'platba neprošla', 'kct' ),
				'heading'    => __( 'Platba neprošla', 'kct' ),
				'paragraphs' => array( __( 'Přihlášku k členství v KČT máme uloženou, ale platba neprošla. Zkuste to prosím znovu, nebo zvolte jiný způsob platby.', 'kct' ) ),
			);
		}

		if ( $order->has_status( 'pending' ) ) {
			return array(
				'topic'      => __( 'zbývá zaplatit', 'kct' ),
				'heading'    => __( 'Zbývá zaplatit', 'kct' ),
				'paragraphs' => array( __( 'Přihlášku k členství v KČT máme uloženou, ale chybí u ní platba. Členství vznikne až zaplacením.', 'kct' ) ),
			);
		}

		if ( $order->has_status( 'on-hold' ) ) {
			return array(
				'topic'      => __( 'čekáme na platbu', 'kct' ),
				'heading'    => __( 'Vaši přihlášku máme', 'kct' ),
				'paragraphs' => array(
					__( 'Děkujeme za přihlášku k členství v KČT. Členství vznikne zaplacením, teď tedy čekáme na platbu.', 'kct' ),
					__( 'Jakmile dorazí, zapíšeme vás do evidence členů KČT. Elektronický průkaz vám pak přijde e-mailem přímo z evidence, obvykle během několika dnů.', 'kct' ),
				),
			);
		}

		return $order->is_paid() ? $this->paid_text( $order ) : null;
	}

	/** @return array{topic:string,heading:string,paragraphs:string[]} */
	private function paid_text( WC_Order $order ): array {
		$state = $this->applications->find_by_order( $order )?->state;

		if ( State::CANCELLED === $state ) {
			return array(
				'topic'      => __( 'platba dorazila po zrušení', 'kct' ),
				'heading'    => __( 'Platba dorazila po zrušení přihlášky', 'kct' ),
				'paragraphs' => array( __( 'Platbu jsme dostali, ale přihláška k členství v KČT už byla mezitím zrušená a údaje z ní smazané. Ozveme se vám a domluvíme se na nové přihlášce, nebo na vrácení peněz.', 'kct' ) ),
			);
		}

		if ( State::REGISTERED === $state ) {
			return array(
				'topic'      => __( 'zapsáno v evidenci', 'kct' ),
				'heading'    => __( 'Přihláška je vyřízená', 'kct' ),
				'paragraphs' => array( __( 'Členství je zaplacené a zápis do evidence členů KČT je hotový. Elektronický průkaz posílá e-mailem přímo evidence.', 'kct' ) ),
			);
		}

		$next = __( 'Teď vás zapíšeme do evidence členů KČT. Elektronický průkaz vám pošle e-mailem přímo evidence, obvykle během několika dnů.', 'kct' );

		// Kategorie zdarma: žádná platba dorazit nemohla.
		if ( (float) $order->get_total() <= 0 ) {
			return array(
				'topic'      => __( 'přijata', 'kct' ),
				'heading'    => __( 'Vaši přihlášku máme', 'kct' ),
				'paragraphs' => array( __( 'Děkujeme za přihlášku k členství v KČT. Nic neplatíte.', 'kct' ), $next ),
			);
		}

		return array(
			'topic'      => __( 'platba dorazila', 'kct' ),
			'heading'    => __( 'Platba dorazila, děkujeme', 'kct' ),
			'paragraphs' => array( __( 'Členství v KČT máte zaplacené.', 'kct' ), $next ),
		);
	}
}
