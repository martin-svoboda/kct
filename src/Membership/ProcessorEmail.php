<?php

namespace Kct\Membership;

use Kct\Models\MembershipModel;
use WC_Email;
use WC_Order;

/**
 * E-mail zpracovatelům přihlášek.
 *
 * Nastavuje se vedle ostatních e-mailů obchodu ve WooCommerce → Nastavení →
 * E-maily; tam se vyplňují i adresy příjemců. Každý dostane vlastní zprávu,
 * protože každý má vlastní odkaz.
 *
 * Třída se načte, až když WooCommerce skládá seznam e-mailů — dřív její předek
 * neexistuje.
 */
class ProcessorEmail extends WC_Email {
	/** Klíč v seznamu e-mailů WooCommerce. */
	const KEY = 'Kct_Membership_Processor';

	private string $event = Notifier::EVENT_NEW;

	private string $link = '';

	public function __construct( private AccessLinks $links ) {
		$this->id            = 'kct_membership_processor';
		$this->title         = __( 'Členská přihláška', 'kct' );
		$this->description   = __( 'Upozornění lidem, kteří zapisují členy do evidence KČT. Každý příjemce dostane vlastní odkaz na přihlášku.', 'kct' );
		$this->template_html = 'emails/membership-processor.php';
		$this->template_base = dirname( __DIR__, 2 ) . '/templates/';
		$this->placeholders  = array(
			'{event}'        => '',
			'{order_number}' => '',
		);

		parent::__construct();

		$this->recipient = $this->get_option( 'recipient', '' );

		if ( '' === $this->recipient ) {
			$this->recipient = get_option( 'admin_email' );
		}
	}

	/** @return array<string,array{0:string,1:string}> Nadpis a vysvětlení podle události. */
	private static function texts(): array {
		return array(
			Notifier::EVENT_NEW       => array(
				__( 'Nová členská přihláška', 'kct' ),
				__( 'Přes web přišla nová přihláška. Do evidence KČT ji zapište, až dorazí platba.', 'kct' ),
			),
			Notifier::EVENT_PAID      => array(
				__( 'Přihláška je zaplacená', 'kct' ),
				__( 'Platba dorazila. Zapište prosím člena do evidence KČT a potom přihlášku na webu uzavřete.', 'kct' ),
			),
			Notifier::EVENT_UNPAID    => array(
				__( 'Přihláška čeká na platbu', 'kct' ),
				__( 'Platba k přihlášce není potvrzená. Zkontrolujte prosím účet. Když dorazila celá částka, potvrďte to na stránce přihlášky, jinak ji web po čase zruší.', 'kct' ),
			),
			Notifier::EVENT_UNHANDLED => array(
				__( 'Zaplacená přihláška čeká na zápis', 'kct' ),
				__( 'Přihláška je zaplacená, ale na webu není označená jako zapsaná. Člen čeká na průkaz.', 'kct' ),
			),
			Notifier::EVENT_RETURNED  => array(
				__( 'Zaplacená objednávka byla zrušena', 'kct' ),
				__( 'Objednávka k zaplacené přihlášce byla v obchodě zrušena nebo vrácena. Přihláška na webu zůstává otevřená, rozhodněte, co s ní. Jinak její údaje web po čase smaže.', 'kct' ),
			),
			Notifier::EVENT_LATE      => array(
				__( 'Platba ke zrušené přihlášce', 'kct' ),
				__( 'K přihlášce, kterou už web zrušil, dorazila platba. Údaje člena jsou smazané. Ozvěte se plátci a domluvte se na nové přihlášce, nebo na vrácení peněz.', 'kct' ),
			),
		);
	}

	/** @return string[] */
	public function recipients(): array {
		return array_values( array_filter( array_map( 'trim', explode( ',', $this->get_recipient() ) ) ) );
	}

	/**
	 * @param string $event  Jedna z Notifier::EVENT_*.
	 * @param string $except Komu neposílat — tomu, kdo událost sám způsobil.
	 */
	public function notify( string $event, MembershipModel $application, WC_Order $order, string $except = '' ): void {
		if ( ! $this->is_enabled() ) {
			return;
		}

		$this->setup_locale();

		$this->event                          = $event;
		$this->object                         = $order;
		$this->placeholders['{event}']        = self::texts()[ $event ][0];
		$this->placeholders['{order_number}'] = $order->get_order_number();

		foreach ( $this->recipients() as $email ) {
			if ( 0 === strcasecmp( $email, $except ) ) {
				continue;
			}

			$this->link = Notifier::EVENT_LATE === $event ? '' : $this->links->url( $application, $email );

			$this->send( $email, $this->get_subject(), $this->get_content(), $this->get_headers(), $this->get_attachments() );
		}

		$this->restore_locale();
	}

	public function get_default_subject() {
		return __( '[{site_title}] {event} (č. {order_number})', 'kct' );
	}

	public function get_default_heading() {
		return '{event}';
	}

	public function get_email_type() {
		return 'html';
	}

	public function get_content_html() {
		return wc_get_template_html(
			$this->template_html,
			array(
				'order'              => $this->object,
				'email_heading'      => $this->get_heading(),
				'intro'              => self::texts()[ $this->event ][1],
				'link'               => $this->link,
				'additional_content' => $this->get_additional_content(),
				'email'              => $this,
			),
			'',
			$this->template_base
		);
	}

	public function init_form_fields() {
		parent::init_form_fields();

		// Kopie by dostala cizí osobní odkaz a šablona je jen v HTML.
		unset( $this->form_fields['cc'], $this->form_fields['bcc'], $this->form_fields['email_type'] );

		$this->form_fields = array_merge(
			array_slice( $this->form_fields, 0, 1 ),
			array(
				'recipient' => array(
					'title'       => __( 'Zpracovatelé', 'kct' ),
					'type'        => 'text',
					'description' => __( 'E-maily lidí, kteří zapisují členy do evidence, oddělené čárkou. Odebranému přestanou platit i dřív poslané odkazy. Prázdné pole znamená e-mail správce webu.', 'kct' ),
					'default'     => '',
				),
			),
			array_slice( $this->form_fields, 1 )
		);
	}
}
