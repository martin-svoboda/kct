<?php
/**
 * Souhrn přihlášky na platební stránce, ve stejné podobě jako příspěvek ve formuláři.
 *
 * @var array $args {
 *     @type string $title Nadpis, třeba „Přihláška č. 1234“.
 *     @type array  $lines Řádky: `name` (jméno člověka), `detail` (položka) a `amount` (cena s měnou, HTML z obchodu).
 *     @type string $total Celkem, HTML z obchodu.
 * }
 */

defined( 'ABSPATH' ) || exit;
?>
<aside class="kct-membership__summary kct-membership-order" aria-label="<?php esc_attr_e( 'Přihláška', 'kct' ); ?>">
	<span class="kct-tricolor" aria-hidden="true"></span>
	<h2 class="kct-membership__summary-title"><?php echo esc_html( $args['title'] ); ?></h2>
	<ul class="kct-membership__lines">
		<?php foreach ( $args['lines'] as $line ) : ?>
			<li>
				<span>
					<strong><?php echo esc_html( '' !== $line['name'] ? $line['name'] : $line['detail'] ); ?></strong>
					<?php if ( '' !== $line['name'] ) : ?>
						<span><?php echo esc_html( $line['detail'] ); ?></span>
					<?php endif; ?>
				</span>
				<span><?php echo wp_kses_post( $line['amount'] ); ?></span>
			</li>
		<?php endforeach; ?>
	</ul>
	<p class="kct-membership__sum">
		<span class="kct-membership__sum-label"><?php esc_html_e( 'Celkem', 'kct' ); ?></span>
		<span class="kct-membership__sum-value"><?php echo wp_kses_post( $args['total'] ); ?></span>
	</p>
</aside>
