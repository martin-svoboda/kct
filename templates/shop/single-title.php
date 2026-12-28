<?php
/**
 * Kategorie a nadpis v souhrnu detailu produktu.
 *
 * @var array $args {
 *     @type WP_Term|null $category Kategorie na štítku, null když produkt žádnou skutečnou nemá.
 * }
 */

defined( 'ABSPATH' ) || exit;

if ( $args['category'] ) :
	?>
	<span class="kct-product__cat"><?php echo esc_html( $args['category']->name ); ?></span>
	<?php
endif;

woocommerce_template_single_title();
