<?php
/**
 * Štítky kategorií nad výpisem produktů.
 *
 * @var array $args {
 *     @type WP_Term[] $terms     Kategorie nejvyšší úrovně, které mají produkty.
 *     @type int       $current   Právě zobrazená kategorie, 0 na stránce obchodu.
 *     @type string    $all_url   Adresa stránky obchodu.
 *     @type int       $all_count Počet všech produktů v katalogu.
 * }
 */

defined( 'ABSPATH' ) || exit;
?>
<nav class="kct-shop-cats" aria-label="<?php esc_attr_e( 'Kategorie produktů', 'kct' ); ?>">
	<a href="<?php echo esc_url( $args['all_url'] ); ?>"<?php echo 0 === $args['current'] ? ' aria-current="page"' : ''; ?>>
		<?php esc_html_e( 'Vše', 'kct' ); ?>
		<span class="count"><?php echo esc_html( (string) $args['all_count'] ); ?></span>
	</a>
	<?php foreach ( $args['terms'] as $category ) : ?>
		<a href="<?php echo esc_url( get_term_link( $category ) ); ?>"<?php echo $category->term_id === $args['current'] ? ' aria-current="page"' : ''; ?>>
			<?php echo esc_html( $category->name ); ?>
			<span class="count"><?php echo esc_html( (string) $category->count ); ?></span>
		</a>
	<?php endforeach; ?>
</nav>
