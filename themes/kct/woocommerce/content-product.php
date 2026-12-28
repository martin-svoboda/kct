<?php
/**
 * Karta produktu ve výpisech: stejná karta jako u příspěvků.
 *
 * Obrázek, kategorie, nadpis, cena se skladem a tlačítko. Háčky WooCommerce
 * zůstávají na svých místech; odkaz kolem celé karty a výchozí nadpis
 * vypíná Kct\Features\Shop, protože je kreslí tahle šablona.
 *
 * @see     woocommerce/templates/content-product.php
 * @package kct
 * @version 9.4.0
 */

defined( 'ABSPATH' ) || exit;

global $product;

if ( ! is_a( $product, WC_Product::class ) || ! $product->is_visible() ) {
	return;
}

// Kategorie na štítku: první skutečná, ne výchozí „Nezařazené“ (dodává plugin).
$kct_category = apply_filters( 'kct_product_category', null, $product );

$kct_link = apply_filters( 'woocommerce_loop_product_link', get_the_permalink(), $product ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce hook.
?>
<li <?php wc_product_class( 'kct-product', $product ); ?>>
	<?php do_action( 'woocommerce_before_shop_loop_item' ); ?>

	<a href="<?php echo esc_url( $kct_link ); ?>" class="kct-product__media" tabindex="-1" aria-hidden="true">
		<?php do_action( 'woocommerce_before_shop_loop_item_title' ); ?>
	</a>

	<div class="kct-product__body">
		<?php if ( $kct_category ) : ?>
			<span class="kct-product__cat"><?php echo esc_html( $kct_category->name ); ?></span>
		<?php endif; ?>

		<h2 class="kct-product__title"><a href="<?php echo esc_url( $kct_link ); ?>"><?php the_title(); ?></a></h2>
		<?php do_action( 'woocommerce_shop_loop_item_title' ); ?>

		<div class="kct-product__buy">
			<div class="kct-product__meta">
				<?php
				do_action( 'woocommerce_after_shop_loop_item_title' );
				echo wc_get_stock_html( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the WooCommerce template.
				?>
			</div>
			<?php do_action( 'woocommerce_after_shop_loop_item' ); ?>
		</div>
	</div>
</li>
