<?php
/**
 * E-mail zájemci o členství. U členských přihlášek nahrazuje šablony WooCommerce.
 *
 * Úvodní odstavce vypisuje CustomerEmails::intro() nad výpisem objednávky.
 *
 * @var WC_Order $order
 * @var string   $email_heading
 * @var bool     $sent_to_admin
 * @var bool     $plain_text
 * @var WC_Email $email
 */

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_email_header', $email_heading, $email );
?>
<p><?php esc_html_e( 'Dobrý den,', 'kct' ); ?></p>
<?php
do_action( 'woocommerce_email_order_details', $order, $sent_to_admin, $plain_text, $email );
do_action( 'woocommerce_email_order_meta', $order, $sent_to_admin, $plain_text, $email );
do_action( 'woocommerce_email_customer_details', $order, $sent_to_admin, $plain_text, $email );
?>
<p><?php echo wp_kses_post( make_clickable( $email->format_string( __( 'Kdybyste cokoli potřebovali, napište nám na {store_email}.', 'kct' ) ) ) ); ?></p>
<?php
do_action( 'woocommerce_email_footer', $email );
