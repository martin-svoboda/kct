<?php
/**
 * E-mail člověku, kterého do členské přihlášky zapsal někdo jiný.
 *
 * @var WC_Order $order
 * @var string[] $names              Osoby z přihlášky, které mají tento e-mail.
 * @var string   $email_heading
 * @var string   $additional_content
 * @var WC_Email $email
 */

use Kct\Membership\Config;

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_email_header', $email_heading, $email );
?>
<p><?php esc_html_e( 'Dobrý den,', 'kct' ); ?></p>
<p>
	<?php
	echo esc_html(
		sprintf(
			/* translators: 1: jméno plátce, 2: číslo přihlášky, 3: jména osob. */
			__( 'v přihlášce k členství v KČT, kterou podává %1$s (č. %2$s), je u této e-mailové adresy uvedeno: %3$s.', 'kct' ),
			$order->get_formatted_billing_full_name(),
			$order->get_order_number(),
			implode( ', ', $names )
		)
	);
	?>
</p>
<p><?php esc_html_e( 'Z přihlášky máme jméno, rodné číslo, pohlaví, občanství, adresu a kontakt, případně údaj o průkazu ZTP. Potřebujeme je k vyřízení přihlášky a k zápisu do evidence KČT.', 'kct' ); ?></p>
<p>
	<?php echo esc_html( Config::birth_number_notice() ); ?>
	<a href="<?php echo esc_url( get_privacy_policy_url() ); ?>"><?php esc_html_e( 'Zásady ochrany osobních údajů a vaše práva', 'kct' ); ?></a>
</p>
<p><?php echo wp_kses_post( make_clickable( $email->format_string( __( 'Pokud s přihláškou nesouhlasíte nebo je v ní chyba, napište nám na {store_email}.', 'kct' ) ) ) ); ?></p>
<?php
if ( $additional_content ) {
	echo wp_kses_post( wpautop( wptexturize( $additional_content ) ) );
}

do_action( 'woocommerce_email_footer', $email );
