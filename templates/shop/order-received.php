<?php
/**
 * Spodek děkovací stránky obchodu: souhrn objednávky a vedle něj adresy.
 *
 * @var array $args {
 *     @type string $summary   Souhrn objednávky, hotové HTML šablony shop/order-lines.
 *     @type array  $addresses Adresy: `title` a `html` (adresa z obchodu, e-mail a telefon).
 *     @type string $downloads Soubory ke stažení, hotové HTML šablony obchodu, nebo prázdné.
 * }
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="kct-received__cols">
	<?php
	// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escapuje šablona shop/order-lines.
	echo $args['summary'];
	?>
	<div class="kct-received__addresses">
		<?php foreach ( $args['addresses'] as $address ) : ?>
			<section>
				<h2 class="kct-membership-done__title"><?php echo esc_html( $address['title'] ); ?></h2>
				<div class="kct-received__panel">
					<address class="kct-address"><?php echo wp_kses_post( $address['html'] ); ?></address>
				</div>
			</section>
		<?php endforeach; ?>
	</div>
</div>
<?php
// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escapuje šablona obchodu order/order-downloads.
echo $args['downloads'];
