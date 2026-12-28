<?php
/**
 * Co bude dál po odeslání přihlášky, pod platebními údaji na děkovací
 * stránce. Platební údaje a shrnutí jsou šablony shop/transfer-payment
 * a shop/order-lines.
 */

defined( 'ABSPATH' ) || exit;

$next = array(
	array( __( 'Teď', 'kct' ), __( 'Pošlete platbu. Údaje máte i v e-mailu.', 'kct' ) ),
	array( __( 'Po zaplacení', 'kct' ), __( 'Přijde potvrzení, že platba dorazila.', 'kct' ) ),
	array( __( 'Do několika dnů', 'kct' ), __( 'Elektronický průkaz pošle e-mailem evidence KČT.', 'kct' ) ),
);
?>
<ol class="kct-membership-done__next">
	<?php foreach ( $next as $step ) : ?>
		<li>
			<span><?php echo esc_html( $step[0] ); ?></span>
			<?php echo esc_html( $step[1] ); ?>
		</li>
	<?php endforeach; ?>
</ol>
