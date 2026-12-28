<?php
/**
 * Přihlášky se nepřijímají.
 *
 * @var array $args {
 *     @type string[] $problems Co chybí nastavit; jen pro správce.
 * }
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="kct-membership">
	<p><?php esc_html_e( 'Přihlášky přes web teď nepřijímáme. Ozvěte se nám prosím.', 'kct' ); ?></p>
	<?php if ( $args['problems'] ) : ?>
		<p><?php esc_html_e( 'Vidí jen správce webu, co je potřeba nastavit:', 'kct' ); ?></p>
		<ul>
			<?php foreach ( $args['problems'] as $problem ) : ?>
				<li><?php echo esc_html( $problem ); ?></li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
</div>
