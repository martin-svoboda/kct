<?php

namespace Kct\Features;

use Automattic\WooCommerce\Utilities\FeaturesUtil;
use Kct\Membership\AccessLinks;
use Kct\Membership\Applications;
use Kct\Membership\Config;
use Kct\Membership\CustomerEmails;
use Kct\Membership\MemberEmail;
use Kct\Membership\Notifier;
use Kct\Membership\OrderFactory;
use Kct\Membership\Privacy;
use Kct\Membership\ProcessorEmail;
use Kct\Membership\ReviewPage;
use Kct\Membership\State;
use Kct\Membership\ThankYouPage;
use Kct\Repositories\MembershipRepository;
use Kct\Settings;
use Kct\Shop\TransferPayment;
use KctDeps\Wpify\PluginUtils\PluginUtils;
use KctDeps\Wpify\Template\WordPressTemplate;
use WC_Email;
use WC_Order;

/**
 * Členské přihlášky: napojení na WooCommerce, lhůty a oprávnění.
 *
 * Platby tahle třída nijak neupravuje. Čte stav objednávky, a když se změní,
 * dá vědět zpracovatelům.
 */
class Membership {
	const CAPABILITY = 'kct_manage_memberships';
	const ROLE       = 'kct_membership';

	/** Denní kontrola lhůt. */
	const DAILY_HOOK = 'kct_membership_daily';

	/** Styl formuláře a platebních stránek, skript formuláře. */
	const ASSET = 'kct-membership-form';

	const REMIND_UNPAID_AFTER = 30 * DAY_IN_SECONDS;
	const CANCEL_UNPAID_AFTER = 60 * DAY_IN_SECONDS;
	const REMIND_PAID_EVERY   = 7 * DAY_IN_SECONDS;

	/** Zaškrtávátka na platební stránce: souhlas se stanovami a potvrzení za další osoby. */
	const CONSENT_FIELD = 'kct_membership_consent';
	const OTHERS_FIELD  = 'kct_membership_others';

	/** Pořadí kroků přihlášky, viz šablona membership/steps. */
	const STEP_PAYMENT = 1;
	const STEP_DONE    = 2;

	public function __construct(
		private Config $config,
		private Applications $applications,
		private MembershipRepository $repository,
		private AccessLinks $links,
		private Notifier $notifier,
		private CustomerEmails $customer_emails,
		private ThankYouPage $thank_you_page,
		private ReviewPage $review_page,
		private Privacy $privacy,
		private PluginUtils $utils,
		private WordPressTemplate $template
	) {
		$this->setup();
	}

	public function setup(): void {
		add_filter( 'pre_update_option_' . Settings::KEY, array( $this, 'take_password' ) );
		add_filter( 'wpmu_drop_tables', array( $this, 'drop_table_with_site' ) );

		if ( ! $this->config->has_woocommerce() ) {
			return;
		}

		add_action( 'before_woocommerce_init', array( $this, 'declare_compatibility' ) );

		if ( ! $this->config->is_set_up() ) {
			return;
		}

		add_filter( 'user_has_cap', array( $this, 'grant_to_administrators' ) );
		add_action( 'admin_init', array( $this, 'add_role' ) );
		add_action( 'init', array( $this, 'register_assets' ) );
		add_action( 'init', array( $this, 'schedule' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_payment_styles' ) );
		add_action( 'template_redirect', array( $this->review_page, 'maybe_render' ), 0 );
		add_filter( 'woocommerce_email_classes', array( $this, 'add_email' ) );
		add_filter( 'woocommerce_payment_complete_order_status', array( $this, 'status_after_payment' ), 10, 3 );
		add_action( 'woocommerce_before_order_object_save', array( $this, 'keep_order_status' ) );
		add_action( 'woocommerce_order_status_changed', array( $this, 'order_status_changed' ), 10, 4 );
		add_filter( 'woocommerce_available_payment_gateways', array( $this, 'hide_cash_on_delivery' ) );
		add_filter( 'woocommerce_coming_soon_exclude', array( $this, 'show_payment_when_coming_soon' ) );
		// Před upozorněními obchodu (priorita 10), aby chyba stála až pod nadpisem.
		add_action( 'before_woocommerce_pay', array( $this, 'render_payment_steps' ), 5 );
		add_filter( 'body_class', array( $this, 'mark_payment_page' ) );
		add_action( 'before_woocommerce_pay_form', array( $this, 'render_order_summary' ) );
		add_action( 'woocommerce_pay_order_before_payment', array( $this, 'render_payment_heading' ) );
		add_filter( 'woocommerce_checkout_show_terms', array( $this, 'hide_shop_terms' ) );
		add_filter( 'woocommerce_pay_order_button_text', array( $this, 'pay_button_text' ) );
		add_filter( 'woocommerce_gateway_title', array( $this, 'transfer_title' ), 10, 2 );
		add_filter( 'woocommerce_gateway_description', array( $this, 'transfer_description' ), 10, 2 );
		add_filter( 'woocommerce_gateway_icon', array( $this, 'transfer_icon' ), 10, 2 );
		add_action( 'woocommerce_pay_order_after_submit', array( $this, 'render_payment_note' ) );
		add_action( 'woocommerce_pay_order_before_submit', array( $this, 'render_consent' ) );
		add_action( 'woocommerce_before_pay_action', array( $this, 'check_consent' ) );
		add_filter( 'woocommerce_cod_process_payment_order_status', array( $this, 'cash_on_delivery_is_not_paid' ), 10, 2 );
		add_action( Applications::PAYMENT_LINK_HOOK, array( $this, 'send_payment_link' ) );
		add_action( self::DAILY_HOOK, array( $this, 'check_deadlines' ) );

		$this->customer_emails->setup();
		$this->thank_you_page->setup();
		$this->privacy->setup();
	}

	/**
	 * Se smazaným webem sítě zmizí i přihlášky; WordPress sám maže jen vlastní tabulky.
	 *
	 * @param string[] $tables
	 *
	 * @return string[]
	 */
	public function drop_table_with_site( array $tables ): array {
		$tables[] = $this->repository->prefixed_table_name();

		return $tables;
	}

	public function declare_compatibility(): void {
		FeaturesUtil::declare_compatibility( 'custom_order_tables', $this->utils->get_plugin_file(), true );
		FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', $this->utils->get_plugin_file(), true );
	}

	/**
	 * Při uložení nastavení převezme heslo zpracovatelů: uloží jen jeho otisk a pole vyprázdní.
	 *
	 * Heslo nesmí zůstat v option, která se celá posílá do HTML administrace.
	 * Zpracuje se ještě před zápisem, aby stránka po uložení hned ukázala, že je nastavené.
	 *
	 * @param mixed $options Nové hodnoty nastavení.
	 *
	 * @return mixed
	 */
	public function take_password( mixed $options ): mixed {
		if ( ! is_array( $options ) || ! array_key_exists( Config::PASSWORD_FIELD, $options ) ) {
			return $options;
		}

		$password = trim( (string) $options[ Config::PASSWORD_FIELD ] );
		unset( $options[ Config::PASSWORD_FIELD ] );

		if ( '' === $password || ! current_user_can( 'manage_options' ) ) {
			return $options;
		}

		if ( mb_strlen( $password ) < Config::PASSWORD_MIN_LENGTH ) {
			add_settings_error(
				Settings::KEY . '_error',
				Config::PASSWORD_FIELD,
				sprintf(
					/* translators: %d: počet znaků. */
					__( 'Heslo zpracovatelů se neuložilo, musí mít aspoň %d znaků.', 'kct' ),
					Config::PASSWORD_MIN_LENGTH
				)
			);

			return $options;
		}

		update_option( Config::PASSWORD_OPTION, wp_hash_password( $password ), false );

		return $options;
	}

	/**
	 * @param array<string,bool> $allcaps
	 *
	 * @return array<string,bool>
	 */
	public function grant_to_administrators( array $allcaps ): array {
		if ( ! empty( $allcaps['manage_options'] ) ) {
			$allcaps[ self::CAPABILITY ] = true;
		}

		return $allcaps;
	}

	public function add_role(): void {
		if ( get_role( self::ROLE ) ) {
			return;
		}

		add_role(
			self::ROLE,
			__( 'Evidence členů', 'kct' ),
			array(
				'read'                 => true,
				self::CAPABILITY       => true,
				// Bez tohohle WooCommerce z administrace přesměruje každého, kdo neumí psát obsah.
				'view_admin_dashboard' => true,
			)
		);
	}

	public function register_assets(): void {
		$info_path = $this->utils->get_plugin_path( 'build/membership-form.asset.php' );
		$info      = file_exists( $info_path ) ? require $info_path : array(
			'dependencies' => array(),
			'version'      => null,
		);

		wp_register_style( self::ASSET, $this->utils->get_plugin_url( 'build/membership-form.css' ), array(), $info['version'] );
		wp_register_script( self::ASSET, $this->utils->get_plugin_url( 'build/membership-form.js' ), $info['dependencies'], $info['version'], true );
	}

	/** Platební a děkovací stránka WooCommerce ve vzhledu webu, jen u členských přihlášek. */
	public function enqueue_payment_styles(): void {
		if ( ! OrderFactory::is_membership( $this->payment_page_order() ) ) {
			return;
		}

		wp_enqueue_style( self::ASSET );
	}

	/**
	 * Obchod v režimu „Již brzy“ skryje i platební stránku, a přihlášku by tak
	 * nešlo zaplatit. Členské platební a děkovací stránky proto zůstávají vidět,
	 * zbytek obchodu dál ne.
	 */
	public function show_payment_when_coming_soon( mixed $excluded ): bool {
		return $excluded || OrderFactory::is_membership( $this->payment_page_order() );
	}

	/** Hlavička a kroky přihlášky nad platební stránkou. */
	public function render_payment_steps(): void {
		$order = $this->pay_order();

		if ( ! OrderFactory::is_membership( $order ) ) {
			return;
		}

		$this->template->print(
			'membership/page-head',
			null,
			array(
				/* translators: %s: číslo objednávky. */
				'eyebrow' => sprintf( __( 'Přihláška č. %s', 'kct' ), $order->get_order_number() ),
				'title'   => __( 'Zaplatit členství', 'kct' ),
			)
		);
		$this->render_steps( self::STEP_PAYMENT );
	}

	/**
	 * Třída pro styl platební stránky přihlášky.
	 *
	 * @param string[] $classes
	 *
	 * @return string[]
	 */
	public function mark_payment_page( array $classes ): array {
		if ( OrderFactory::is_membership( $this->pay_order() ) ) {
			$classes[] = 'kct-membership-pay';
		}

		return $classes;
	}

	/**
	 * Souhrn přihlášky vedle platby. Tabulku obchodu nahrazuje, styl ji u přihlášek skrývá.
	 *
	 * @param WC_Order $order
	 */
	public function render_order_summary( $order ): void {
		if ( ! OrderFactory::is_membership( $order ) ) {
			return;
		}

		$this->template->print(
			'membership/order-summary',
			null,
			array(
				/* translators: %s: číslo objednávky. */
				'title' => sprintf( __( 'Přihláška č. %s', 'kct' ), $order->get_order_number() ),
				'lines' => ThankYouPage::lines( $order ),
				'total' => $order->get_formatted_order_total(),
			)
		);
	}

	public function render_payment_heading(): void {
		if ( OrderFactory::is_membership( $this->pay_order() ) ) {
			$this->template->print( 'membership/payment-heading' );
		}
	}

	/**
	 * Obecný text obchodu o osobních údajích u přihlášky neplatí, o údajích
	 * informuje už formulář.
	 */
	public function hide_shop_terms( mixed $show ): bool {
		return (bool) $show && ! OrderFactory::is_membership( $this->pay_order() );
	}

	public function pay_button_text( mixed $text ): string {
		return OrderFactory::is_membership( $this->pay_order() ) ? __( 'Zobrazit platební údaje', 'kct' ) : (string) $text;
	}

	/**
	 * Převod u přihlášky popisuje, co člověk uvidí dál, místo obecného textu
	 * obchodu o odeslání zboží.
	 *
	 * @param mixed $title
	 * @param mixed $gateway_id
	 */
	public function transfer_title( $title, $gateway_id ): string {
		if ( ! $this->is_membership_transfer( $gateway_id ) ) {
			return (string) $title;
		}

		return TransferPayment::has_qr() ? __( 'Bankovní převod nebo QR platba', 'kct' ) : __( 'Bankovní převod', 'kct' );
	}

	/**
	 * @param mixed $description
	 * @param mixed $gateway_id
	 */
	public function transfer_description( $description, $gateway_id ): string {
		if ( ! $this->is_membership_transfer( $gateway_id ) ) {
			return (string) $description;
		}

		return TransferPayment::has_qr()
			? __( 'Číslo účtu, variabilní symbol a QR kód uvidíte hned na další stránce a přijdou vám i e-mailem.', 'kct' )
			: __( 'Číslo účtu a variabilní symbol uvidíte hned na další stránce a přijdou vám i e-mailem.', 'kct' );
	}

	/**
	 * Štítek „QR“ u převodu, když web QR platbu umí.
	 *
	 * @param mixed $icon
	 * @param mixed $gateway_id
	 */
	public function transfer_icon( $icon, $gateway_id ): string {
		if ( ! $this->is_membership_transfer( $gateway_id ) || ! TransferPayment::has_qr() ) {
			return (string) $icon;
		}

		return '<span class="kct-membership-pay__qr" aria-hidden="true">QR</span>';
	}

	public function render_payment_note(): void {
		if ( OrderFactory::is_membership( $this->pay_order() ) ) {
			$this->template->print( 'membership/payment-note', null, array( 'days' => self::CANCEL_UNPAID_AFTER / DAY_IN_SECONDS ) );
		}
	}

	/**
	 * Souhlas se stanovami. Dává se až u platby: kdo nesouhlasí, nezaplatí,
	 * a nezaplacenou přihlášku denní kontrola zruší.
	 */
	public function render_consent(): void {
		$order = $this->pay_order();

		if ( ! OrderFactory::is_membership( $order ) ) {
			return;
		}

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- jen znovu zaškrtne pole po chybě; platbu ověřuje obchod.
		$this->template->print(
			'membership/consent',
			null,
			array(
				'name'           => self::CONSENT_FIELD,
				'checked'        => ! empty( $_POST[ self::CONSENT_FIELD ] ),
				'statutes_url'   => $this->config->statutes_url(),
				'others_name'    => $this->has_other_persons( $order ) ? self::OTHERS_FIELD : '',
				'others_checked' => ! empty( $_POST[ self::OTHERS_FIELD ] ),
			)
		);
		// phpcs:enable
	}

	/**
	 * Bez souhlasu se nezaplatí: chyba zastaví platbu, obchod před zpracováním
	 * platby počítá chybová hlášení. Nonce platební stránky už ověřil obchod.
	 */
	public function check_consent( WC_Order $order ): void {
		if ( ! OrderFactory::is_membership( $order ) ) {
			return;
		}

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- nonce ověřil obchod před touto akcí.
		$has_others = $this->has_other_persons( $order );
		$agreed     = ! empty( $_POST[ self::CONSENT_FIELD ] );
		$confirmed  = ! $has_others || ! empty( $_POST[ self::OTHERS_FIELD ] );
		// phpcs:enable

		if ( ! $agreed ) {
			wc_add_notice( __( 'Před zaplacením potvrďte souhlas se stanovami.', 'kct' ), 'error' );
		}

		if ( ! $confirmed ) {
			wc_add_notice( __( 'Před zaplacením potvrďte, že ostatní o přihlášce vědí.', 'kct' ), 'error' );
		}

		if ( ! $agreed || ! $confirmed ) {
			return;
		}

		/* translators: %s: adresa stanov. */
		$note = sprintf( __( 'Zájemce před platbou souhlasil se stanovami: %s', 'kct' ), $this->config->statutes_url() );

		if ( $has_others ) {
			$note .= "\n" . __( 'Potvrdil také, že ostatní osoby o přihlášce vědí a že děti přihlašuje jako zákonný zástupce nebo s jeho souhlasem.', 'kct' );
		}

		$order->add_order_note( $note );
	}

	/**
	 * U členství není co doručit, dobírka se proto na platební stránce nenabízí.
	 *
	 * @param array<string,\WC_Payment_Gateway> $gateways
	 *
	 * @return array<string,\WC_Payment_Gateway>
	 */
	public function hide_cash_on_delivery( $gateways ) {
		$order_id = absint( get_query_var( 'order-pay' ) );

		if ( $order_id && isset( $gateways['cod'] ) && OrderFactory::is_membership( wc_get_order( $order_id ) ) ) {
			unset( $gateways['cod'] );
		}

		return $gateways;
	}

	/**
	 * Pojistka pro platbu mimo platební stránku, třeba přes REST rozhraní pokladny:
	 * dobírku WooCommerce jinak bere jako zaplacenou hned při objednání.
	 *
	 * @param string   $status
	 * @param WC_Order $order
	 */
	public function cash_on_delivery_is_not_paid( $status, $order ): string {
		return OrderFactory::is_membership( $order ) ? 'on-hold' : (string) $status;
	}

	public function schedule(): void {
		if ( ! wp_next_scheduled( self::DAILY_HOOK ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::DAILY_HOOK );
		}
	}

	/**
	 * @param array<string,WC_Email> $emails
	 *
	 * @return array<string,WC_Email>
	 */
	public function add_email( array $emails ): array {
		$emails[ ProcessorEmail::KEY ] = new ProcessorEmail( $this->links );
		$emails[ MemberEmail::KEY ]    = new MemberEmail();

		return $emails;
	}

	/**
	 * Zaplacená přihláška čeká na zápis. WooCommerce by ji rovnou dokončilo,
	 * protože v objednávce není zboží k odeslání.
	 *
	 * @param string        $status
	 * @param int           $order_id
	 * @param WC_Order|null $order
	 */
	public function status_after_payment( $status, $order_id, $order = null ): string {
		return OrderFactory::is_membership( $order ) ? 'processing' : (string) $status;
	}

	/**
	 * Stav zaplacené objednávky drží podle přihlášky, ať ho mění kdokoli.
	 *
	 * Ještě před uložením, aby plátci i zpracovatelům odešly e-maily až ke
	 * správnému stavu.
	 */
	public function keep_order_status( WC_Order $order ): void {
		if ( ! isset( $order->get_changes()['status'] ) || ! $order->has_status( array( 'processing', 'completed' ) ) ) {
			return;
		}

		$status = $this->applications->paid_status( $order );

		if ( null === $status || $order->has_status( $status ) ) {
			return;
		}

		$order->set_status( $status, false );

		if ( 'processing' === $status ) {
			$order->set_date_completed( null );
		}

		$order->add_order_note(
			'processing' === $status
				? __( 'Objednávka je ve stavu „Zpracovává se“, dokud zpracovatel v přihlášce nepotvrdí zápis do evidence KČT. Pak se dokončí sama.', 'kct' )
				: __( 'Objednávka zůstává dokončená, členství je zapsané v evidenci KČT.', 'kct' )
		);
	}

	/**
	 * Změna stavu objednávky → zpráva zpracovatelům.
	 *
	 * Je jedno, kdo stav změnil: zákazník potvrzením převodu, brána, plugin na
	 * párování plateb, nebo člověk ve WooCommerce.
	 */
	public function order_status_changed( int $order_id, string $from, string $to, WC_Order $order ): void {
		$application = $this->applications->find_by_order( $order );

		if ( ! $application ) {
			return;
		}

		$paid_statuses = wc_get_is_paid_statuses();
		$was_paid      = in_array( $from, $paid_statuses, true );
		$is_paid       = in_array( $to, $paid_statuses, true );

		if ( State::NEW !== $application->state ) {
			if ( State::CANCELLED === $application->state && $is_paid && ! $was_paid ) {
				$this->notifier->notify( Notifier::EVENT_LATE, $application, $order );
			}

			return;
		}

		if ( in_array( $to, array( 'cancelled', 'refunded' ), true ) ) {
			if ( $was_paid ) {
				$this->notifier->notify( Notifier::EVENT_RETURNED, $application, $order );
			} else {
				$this->applications->close( $application, State::CANCELLED, '' );
			}

			return;
		}

		if ( in_array( $from, array( 'pending', 'failed' ), true ) && ( $is_paid || 'on-hold' === $to ) ) {
			$this->notifier->notify( $is_paid ? Notifier::EVENT_PAID : Notifier::EVENT_NEW, $application, $order, $this->applications->actor() );
			$this->notifier->inform_members( $this->applications->data( $application )['persons'] ?? array(), $order );

			return;
		}

		if ( $is_paid && ! $was_paid ) {
			$this->notifier->notify( Notifier::EVENT_PAID, $application, $order, $this->applications->actor() );
		}
	}

	/** Připomene platbu tomu, kdo na platební stránce nedošel do konce. */
	public function send_payment_link( int $order_id ): void {
		$order = wc_get_order( $order_id );

		if ( $order instanceof WC_Order && $order->has_status( 'pending' ) ) {
			WC()->mailer()->customer_invoice( $order );
		}
	}

	/**
	 * Lhůty: připomínky zpracovatelům a zrušení toho, co nikdo nezaplatil.
	 *
	 * Zaplacená přihláška se sama nikdy nezruší ani nesmaže. Když se peníze
	 * vrátí, není ke zápisu důvod a údaje se smažou po stejné lhůtě jako
	 * u nezaplacené.
	 */
	public function check_deadlines(): void {
		$now = time();

		foreach ( $this->repository->find_open() as $application ) {
			$order = $this->applications->order( $application );

			if ( ! $order ) {
				// Objednávku někdo v obchodě trvale smazal. K čemu přihláška patřila, už nejde zjistit.
				$this->applications->close( $application, State::CANCELLED, '' );
				continue;
			}

			$age = $now - $application->created_at;

			$paid_at = $order->get_date_paid()?->getTimestamp();

			// Datum platby zůstává i po vrácení peněz nebo přesunu do koše, stav ne.
			if ( $order->is_paid() || $paid_at ) {
				$returned_at = $order->has_status( array( 'cancelled', 'refunded', 'trash' ) ) ? $order->get_date_modified()?->getTimestamp() : null;

				if ( $returned_at && $now - $returned_at >= self::CANCEL_UNPAID_AFTER ) {
					$this->applications->close( $application, State::CANCELLED, '' );
					continue;
				}

				if ( $now - max( $application->reminded_at, (int) $paid_at ) >= self::REMIND_PAID_EVERY ) {
					$this->notifier->notify( $order->is_paid() ? Notifier::EVENT_UNHANDLED : Notifier::EVENT_RETURNED, $application, $order );
					$this->applications->mark_reminded( $application );
				}
			} elseif ( $age >= self::CANCEL_UNPAID_AFTER ) {
				$this->applications->cancel( $application, '' );
			} elseif ( $age >= self::REMIND_UNPAID_AFTER && ! $application->reminded_at && $order->has_status( 'on-hold' ) ) {
				$this->notifier->notify( Notifier::EVENT_UNPAID, $application, $order );
				$this->applications->mark_reminded( $application );
			}
		}
	}

	/** Objednávka na platební nebo děkovací stránce, nebo null. */
	private function payment_page_order(): ?WC_Order {
		$order = wc_get_order( absint( get_query_var( 'order-pay', get_query_var( 'order-received' ) ) ) );

		return $order instanceof WC_Order ? $order : null;
	}

	/** Jestli jsou v přihlášce i jiní lidé než plátce. */
	private function has_other_persons( WC_Order $order ): bool {
		$application = $this->applications->find_by_order( $order );

		return $application && count( $this->applications->data( $application )['persons'] ?? array() ) > 1;
	}

	private function is_membership_transfer( mixed $gateway_id ): bool {
		return TransferPayment::METHOD === $gateway_id && OrderFactory::is_membership( $this->pay_order() );
	}

	/** Objednávka na platební stránce, nebo null. */
	private function pay_order(): ?WC_Order {
		$order = wc_get_order( absint( get_query_var( 'order-pay' ) ) );

		return $order instanceof WC_Order ? $order : null;
	}

	private function render_steps( int $current ): void {
		$this->template->print( 'membership/steps', null, array( 'current' => $current ) );
	}
}
