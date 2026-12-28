<?php

namespace Kct\Membership;

use WC_Email;
use WC_Order;

/**
 * E-mail lidem, které do přihlášky zapsal někdo jiný.
 *
 * Údaje o sobě web nedali sami, takže se o nich musí dozvědět (čl. 14 GDPR).
 * Rodné číslo ani jiné údaje v e-mailu nejsou.
 *
 * Třída se načte, až když WooCommerce skládá seznam e-mailů — dřív její předek
 * neexistuje.
 */
class MemberEmail extends WC_Email {
	/** Klíč v seznamu e-mailů WooCommerce. */
	const KEY = 'Kct_Membership_Member';

	/** @var string[] Jména osob, kterých se zpráva týká. */
	private array $names = array();

	public function __construct() {
		$this->id             = 'kct_membership_member';
		$this->customer_email = true;
		$this->title          = __( 'Členská přihláška – další osoby', 'kct' );
		$this->description    = __( 'Informace o zpracování údajů pro lidi, které do členské přihlášky zapsal plátce. Odchází po odeslání platební stránky.', 'kct' );
		$this->template_html  = 'emails/membership-member.php';
		$this->template_base  = dirname( __DIR__, 2 ) . '/templates/';

		parent::__construct();
	}

	/**
	 * Každá adresa dostane jednu zprávu; na adresu plátce se neposílá nic.
	 *
	 * @param array $persons Osoby z přihlášky, první je plátce.
	 */
	public function notify( array $persons, WC_Order $order ): void {
		if ( ! $this->is_enabled() ) {
			return;
		}

		$payer      = strtolower( $persons[0]['email'] ?? '' );
		$recipients = array();

		foreach ( array_slice( $persons, 1 ) as $person ) {
			$email = strtolower( $person['email'] );

			if ( $email !== $payer ) {
				$recipients[ $email ][] = trim( $person['first_name'] . ' ' . $person['last_name'] );
			}
		}

		$this->setup_locale();
		$this->object = $order;

		foreach ( $recipients as $email => $names ) {
			$this->names = $names;
			$this->send( $email, $this->get_subject(), $this->get_content(), $this->get_headers(), $this->get_attachments() );
		}

		$this->restore_locale();
	}

	public function get_default_subject() {
		return __( '[{site_title}] Jste v přihlášce do KČT', 'kct' );
	}

	public function get_default_heading() {
		return __( 'Jste v přihlášce do KČT', 'kct' );
	}

	public function get_email_type() {
		return 'html';
	}

	public function get_content_html() {
		return wc_get_template_html(
			$this->template_html,
			array(
				'order'              => $this->object,
				'names'              => $this->names,
				'email_heading'      => $this->get_heading(),
				'additional_content' => $this->get_additional_content(),
				'email'              => $this,
			),
			'',
			$this->template_base
		);
	}

	public function init_form_fields() {
		parent::init_form_fields();

		// Šablona je jen v HTML.
		unset( $this->form_fields['email_type'] );
	}
}
