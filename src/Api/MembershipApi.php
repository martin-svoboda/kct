<?php

namespace Kct\Api;

use Kct\Membership\ApplicationForm;
use Kct\Membership\Applications;
use Kct\Membership\Config;
use Kct\Membership\Pricing;
use WP_Error;
use WP_REST_Controller;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

/**
 * Příjem členských přihlášek z formuláře.
 *
 * Bez nonce schválně: stránka s formulářem může ležet v cache a nonce by v ní
 * zastaral. Přihlášku smí podat kdokoli a nic se tu neděje jménem přihlášeného
 * uživatele, takže by neměl co chránit.
 */
class MembershipApi extends WP_REST_Controller {
	/** @var string */
	protected $namespace = 'kct/v1';

	/** Pole, které člověk nevidí, a robot ho vyplní. */
	const HONEYPOT = 'website';

	const MAX_PER_HOUR = 10;

	private const RATE_PREFIX = 'kct_membership_rate_';

	public function __construct(
		private Config $config,
		private ApplicationForm $form,
		private Applications $applications
	) {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	public function register_routes() {
		if ( ! $this->config->is_set_up() ) {
			return;
		}

		register_rest_route(
			$this->namespace,
			'membership',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'submit' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	public function submit( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		if ( ! $this->config->is_open() ) {
			return new WP_Error( 'kct_membership_closed', __( 'Přihlášky teď nepřijímáme.', 'kct' ), array( 'status' => 503 ) );
		}

		$input = (array) $request->get_json_params();

		if ( '' !== (string) ( $input[ self::HONEYPOT ] ?? '' ) ) {
			return new WP_Error( 'kct_membership_failed', __( 'Přihlášku se nepodařilo odeslat.', 'kct' ), array( 'status' => 400 ) );
		}

		$parsed = $this->form->parse( $input, array_keys( WC()->countries->get_countries() ), wp_date( 'Y-m-d' ) );
		$quote  = array();

		if ( ! $parsed['errors'] ) {
			$pricing = $this->config->pricing();

			// Formulář z cache může nabízet předplatné, které už správce zrušil.
			if ( ! $pricing->has_magazine() ) {
				foreach ( array_keys( $parsed['data']['persons'] ) as $index ) {
					$parsed['data']['persons'][ $index ]['magazine'] = false;
				}
			}

			$quote = $pricing->quote( $parsed['data']['persons'] );

			if ( Pricing::ERROR_FAMILY === $quote['error'] ) {
				$parsed['errors']['form'] = Config::family_rule() . ' ' . __( 'U ostatních zrušte zaškrtnutí „Patří do rodiny“.', 'kct' );
			}
		}

		if ( $parsed['errors'] ) {
			return new WP_REST_Response( array( 'errors' => $parsed['errors'] ), 422 );
		}

		// Až tady, ať překlepy ve formuláři neukrajují z limitu.
		if ( ! $this->allow() ) {
			return new WP_Error( 'kct_membership_rate', __( 'Z vaší adresy přišlo příliš mnoho přihlášek. Zkuste to prosím za hodinu.', 'kct' ), array( 'status' => 429 ) );
		}

		$order = $this->applications->create( $parsed['data'], $quote );

		if ( is_wp_error( $order ) ) {
			wc_get_logger()->error( 'Členskou přihlášku se nepodařilo založit: ' . $order->get_error_message(), array( 'source' => 'kct' ) );

			return new WP_Error( 'kct_membership_failed', __( 'Přihlášku se nepodařilo odeslat. Zkuste to prosím později, nebo se nám ozvěte.', 'kct' ), array( 'status' => 500 ) );
		}

		return new WP_REST_Response( array( 'redirect' => $order->needs_payment() ? $order->get_checkout_payment_url() : $order->get_checkout_order_received_url() ), 201 );
	}

	private function allow(): bool {
		// shortcut: za reverzní proxy mají všichni stejnou adresu; pak ji musí do REMOTE_ADDR doplnit server.
		$key   = self::RATE_PREFIX . md5( sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) ) . wp_salt( 'nonce' ) );
		$count = (int) get_transient( $key );

		if ( $count >= self::MAX_PER_HOUR ) {
			return false;
		}

		set_transient( $key, $count + 1, HOUR_IN_SECONDS );

		return true;
	}
}
