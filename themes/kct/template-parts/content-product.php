<?php
/**
 * Detail produktu WooCommerce.
 *
 * Obrázky, nadpis, cenu i záložky skládá WooCommerce v obsahu stránky,
 * šablona přidá jen drobečky. Hodnocení jsou v záložce, ne pod obsahem.
 *
 * @package kct
 */

?>

<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
	<header class="entry-header">
		<?php get_template_part( 'template-parts/breadcrumbs', null, array( 'muted' => true ) ); ?>
	</header><!-- .entry-header -->

	<div class="entry-content">
		<?php the_content(); ?>
	</div><!-- .entry-content -->
</article><!-- #post-<?php the_ID(); ?> -->
