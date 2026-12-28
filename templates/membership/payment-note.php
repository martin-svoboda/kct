<?php
/**
 * Poznámka u tlačítka na platební stránce přihlášky.
 *
 * @var array $args {
 *     @type int $days Za kolik dní se nezaplacená přihláška zruší.
 * }
 */

defined( 'ABSPATH' ) || exit;
?>
<p class="kct-membership-pay__note">
	<?php
	/* translators: %d: počet dní. */
	echo esc_html( sprintf( __( 'Členství vznikne zaplacením. Nezaplacenou přihlášku po %d dnech zrušíme.', 'kct' ), $args['days'] ) );
	?>
</p>
