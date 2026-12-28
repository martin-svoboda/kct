<?php
/**
 * Kroky členské přihlášky: přihláška, platba, hotovo.
 *
 * @var array $args {
 *     @type int $current Pořadí právě probíhajícího kroku od nuly.
 * }
 */

defined( 'ABSPATH' ) || exit;

$steps = array(
	__( 'Přihláška', 'kct' ),
	__( 'Platba', 'kct' ),
	__( 'Hotovo', 'kct' ),
);
?>
<ol class="kct-membership-steps">
	<?php foreach ( $steps as $index => $step ) : ?>
		<?php
		$state = 'next';

		if ( $index < $args['current'] ) {
			$state = 'done';
		} elseif ( $index === $args['current'] ) {
			$state = 'current';
		}
		?>
		<li class="kct-membership-steps__step is-<?php echo esc_attr( $state ); ?>"<?php echo 'current' === $state ? ' aria-current="step"' : ''; ?>>
			<span class="kct-membership-steps__dot" aria-hidden="true"><?php echo 'done' === $state ? '✓' : esc_html( (string) ( $index + 1 ) ); ?></span>
			<?php echo esc_html( $step ); ?>
			<?php if ( 'done' === $state ) : ?>
				<span class="screen-reader-text"><?php esc_html_e( '(hotovo)', 'kct' ); ?></span>
			<?php endif; ?>
		</li>
	<?php endforeach; ?>
</ol>
