<?php
/**
 * E-mail zpracovatelům členských přihlášek.
 *
 * Rodné číslo, datum narození ani adresa sem nepatří — zpráva se dá přeposlat
 * a zůstane ležet v poště. Na údaje vede zaheslovaný odkaz.
 *
 * @var WC_Order $order
 * @var string   $email_heading
 * @var string   $intro
 * @var string   $link               Prázdný, když už není co zobrazit.
 * @var string   $additional_content
 * @var WC_Email $email
 */

use Kct\Membership\OrderFactory;

defined( 'ABSPATH' ) || exit;

$payment_method = OrderFactory::payment_method( $order );

do_action( 'woocommerce_email_header', $email_heading, $email );
?>
<p><?php echo esc_html( $intro ); ?></p>

<ul>
	<li><?php echo esc_html( sprintf( /* translators: %s: číslo přihlášky. */ __( 'Číslo a variabilní symbol: %s', 'kct' ), $order->get_order_number() ) ); ?></li>
	<li><?php echo esc_html( sprintf( /* translators: %s: jméno plátce. */ __( 'Plátce: %s', 'kct' ), $order->get_formatted_billing_full_name() ) ); ?></li>
	<li><?php echo wp_kses_post( sprintf( /* translators: %s: částka. */ __( 'Částka: %s', 'kct' ), $order->get_formatted_order_total() ) ); ?></li>
	<?php if ( '' !== $payment_method ) : ?>
		<li><?php echo esc_html( sprintf( /* translators: %s: název platební metody z obchodu. */ __( 'Způsob platby: %s', 'kct' ), $payment_method ) ); ?></li>
	<?php endif; ?>
	<li><?php echo esc_html( $order->is_paid() ? __( 'Zaplaceno: ano', 'kct' ) : __( 'Zaplaceno: zatím ne', 'kct' ) ); ?></li>
</ul>

<?php if ( '' !== $link ) : ?>
	<p><a class="button" href="<?php echo esc_url( $link ); ?>"><?php esc_html_e( 'Otevřít přihlášku', 'kct' ); ?></a></p>
	<p><?php esc_html_e( 'Odkaz je jen pro vás, nepřeposílejte ho. Stránka se zeptá na heslo zpracovatelů, které vám dal správce webu.', 'kct' ); ?></p>
<?php endif; ?>

<?php
if ( $additional_content ) {
	echo wp_kses_post( wpautop( wptexturize( $additional_content ) ) );
}

do_action( 'woocommerce_email_footer', $email );
