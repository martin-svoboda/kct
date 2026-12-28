<?php
/**
 * The sidebar containing the main widget area
 *
 * @link https://developer.wordpress.org/themes/basics/template-files/#template-partials
 *
 * @package kct
 */

if ( ! is_active_sidebar( 'sidebar-1' ) || is_singular('akce') || is_singular('odbory') || is_singular('trasa') ) {
	return;
}

// Obchod je na celou šířku: výpis, detail, košík, pokladna i účet.
if ( function_exists( 'is_woocommerce' ) && ( is_woocommerce() || is_cart() || is_checkout() || is_account_page() ) ) {
	return;
}
?>

<aside id="secondary" class="widget-area">
	<?php dynamic_sidebar( 'sidebar-1' ); ?>
</aside><!-- #secondary -->
