<?php
/**
 * Souhrn objednávky na děkovací stránce obchodu i přihlášky: položky,
 * u obchodu i mezisoučet, doprava a způsob platby, a nakonec celkem.
 *
 * @var array $args {
 *     @type string $id    Id nadpisu.
 *     @type string $title Nadpis.
 *     @type array  $lines Řádky: `name` (může být prázdné), `detail` a `amount` (HTML z obchodu).
 *     @type string $total Celkem, HTML z obchodu.
 * }
 */

defined( 'ABSPATH' ) || exit;
?>
<section class="kct-membership-done__summary" aria-labelledby="<?php echo esc_attr( $args['id'] ); ?>">
	<h2 class="kct-membership-done__title" id="<?php echo esc_attr( $args['id'] ); ?>"><?php echo esc_html( $args['title'] ); ?></h2>
	<ul>
		<?php foreach ( $args['lines'] as $line ) : ?>
			<li>
				<span>
					<?php if ( '' !== $line['name'] ) : ?>
						<strong><?php echo esc_html( $line['name'] ); ?></strong> ·
					<?php endif; ?>
					<?php echo esc_html( $line['detail'] ); ?>
				</span>
				<span class="kct-membership-done__amount"><?php echo wp_kses_post( $line['amount'] ); ?></span>
			</li>
		<?php endforeach; ?>
		<li class="kct-membership-done__total">
			<span><?php esc_html_e( 'Celkem', 'kct' ); ?></span>
			<span class="kct-membership-done__amount"><?php echo wp_kses_post( $args['total'] ); ?></span>
		</li>
	</ul>
</section>
