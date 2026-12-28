<?php

namespace Kct\Features;

use Kct\Shop\ThankYouPage;
use KctDeps\Wpify\Template\WordPressTemplate;
use WC_Order;
use WC_Product;
use WC_Template_Loader;
use WP_Term;

defined( 'ABSPATH' ) || exit;

/**
 * Obchod ve vzhledu šablony.
 *
 * Styly WooCommerce se nenačítají, obchod nese jen styly šablony. Kartu
 * produktu kreslí themes/kct/woocommerce/content-product.php, nad výpisem
 * jsou štítky kategorií. Košík v hlavičce je blok Mini košík, vypisuje ho
 * header.php přes filtr kct_header_cart.
 *
 * Detail produktu skládá WooCommerce v obsahu stránky (šablona nemá podporu
 * WooCommerce, běží v režimu kompatibility). Šablona u produktu vypisuje jen
 * drobečky (template-parts/content-product.php), kategorii a nadpis přidává
 * tahle třída do souhrnu a hodnocení vrací do záložky.
 */
class Shop {
	/** Štítky kategorií mají smysl až od dvou kategorií. */
	const MIN_CATEGORIES = 2;

	/** Markup košíku do hlavičky šablony, viz themes/kct/header.php. */
	const HEADER_CART_FILTER = 'kct_header_cart';

	/** Kategorie na štítku produktu (WP_Term|null), viz themes/kct/woocommerce/content-product.php. */
	const PRODUCT_CATEGORY_FILTER = 'kct_product_category';

	public function __construct(
		private ThankYouPage $thank_you_page,
		private WordPressTemplate $template
	) {
		$this->setup();
	}

	public function setup(): void {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}

		$this->thank_you_page->setup();
		add_filter( 'woocommerce_enqueue_styles', '__return_empty_array' );
		add_action( 'woocommerce_init', array( $this, 'remove_loop_markup' ) );
		add_filter( 'woocommerce_loop_add_to_cart_args', array( $this, 'add_to_cart_args' ), 10, 2 );
		add_filter( 'woocommerce_blocks_product_grid_item_html', array( $this, 'product_grid_item' ), 10, 3 );
		add_action( 'woocommerce_before_shop_loop', array( $this, 'render_categories' ), 15 );
		add_filter( self::HEADER_CART_FILTER, array( $this, 'header_cart' ) );
		add_filter( 'gettext_woocommerce', array( $this, 'translate_missing' ), 10, 2 );
		add_filter( 'render_block_woocommerce/mini-cart-contents', array( $this, 'translate_close_label' ) );
		add_action( 'woocommerce_my_account_my_orders_column_order-status', array( $this, 'render_order_status' ) );
		add_filter( self::PRODUCT_CATEGORY_FILTER, array( $this, 'product_category' ), 10, 2 );
		add_action( 'woocommerce_single_product_summary', array( $this, 'render_single_title' ), 4 );
		add_filter( 'woocommerce_product_tabs', array( $this, 'restore_reviews_tab' ), 20 );
		add_filter( 'comments_template', array( WC_Template_Loader::class, 'comments_template_loader' ) );
		add_filter( 'woocommerce_product_description_heading', '__return_empty_string' );
		add_filter( 'woocommerce_product_additional_information_heading', '__return_empty_string' );
	}

	/** První skutečná kategorie produktu, ne výchozí „Nezařazené“. */
	public function product_category( ?WP_Term $category, WC_Product $product ): ?WP_Term {
		foreach ( wc_get_product_terms( $product->get_id(), 'product_cat' ) as $term ) {
			if ( (int) get_option( 'default_product_cat' ) !== $term->term_id ) {
				return $term;
			}
		}

		return $category;
	}

	/**
	 * Kategorie a nadpis v souhrnu detailu. V režimu kompatibility WooCommerce
	 * svůj nadpis odebere, protože ho čeká v hlavičce šablony; když ho
	 * vypisuje sám, nechá se mu.
	 */
	public function render_single_title(): void {
		global $product;

		if ( ! $product instanceof WC_Product || has_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_title' ) ) {
			return;
		}

		$this->template->print(
			'shop/single-title',
			null,
			array(
				'category' => $this->product_category( null, $product ),
			)
		);
	}

	/**
	 * V režimu kompatibility WooCommerce záložku hodnocení vynechá a nechá je
	 * na komentářích šablony. Šablona je u produktu nevypisuje, patří do záložky.
	 */
	public function restore_reviews_tab( array $tabs ): array {
		$defaults = woocommerce_default_product_tabs( array() );

		if ( isset( $defaults['reviews'] ) ) {
			$tabs['reviews'] = $defaults['reviews'];
		}

		return $tabs;
	}

	/** Stav objednávky v přehledu účtu jako barevný štítek místo holého textu. */
	public function render_order_status( WC_Order $order ): void {
		$this->template->print(
			'shop/order-status',
			null,
			array(
				'status' => $order->get_status(),
				'label'  => wc_get_order_status_name( $order->get_status() ),
			)
		);
	}

	/**
	 * Blok Mini košík do hlavičky, jen když obchod něco prodává. WooCommerce
	 * může web mít jen kvůli přihláškám, a pak by košík v hlavičce mátl.
	 */
	public function header_cart( string $html ): string {
		$has_products = (bool) wc_get_products(
			array(
				'status'     => 'publish',
				'visibility' => 'catalog',
				'limit'      => 1,
				'return'     => 'ids',
			)
		);

		return $has_products ? trim( do_blocks( '<!-- wp:woocommerce/mini-cart /-->' ) ) : $html;
	}

	/**
	 * Text, který český překlad WooCommerce zatím nemá. Jakmile ho překlad
	 * dostane, platí jeho znění.
	 */
	public function translate_missing( string $translation, string $text ): string {
		if ( $translation === $text && 'Your cart is empty' === $text ) {
			return __( 'Váš košík je prázdný', 'kct' );
		}

		return $translation;
	}

	/** Tlačítko „Zavřít“ v košíku má popisek v bloku napevno anglicky. */
	public function translate_close_label( string $html ): string {
		return str_replace( 'aria-label="Close"', 'aria-label="' . esc_attr__( 'Zavřít', 'kct' ) . '"', $html );
	}

	/**
	 * Odkaz kolem celé karty a nadpis produktu kreslí šablona karty sama,
	 * výchozí výstup WooCommerce by je zdvojil. Ostatní háčky karty zůstávají.
	 */
	public function remove_loop_markup(): void {
		remove_action( 'woocommerce_before_shop_loop_item', 'woocommerce_template_loop_product_link_open', 10 );
		remove_action( 'woocommerce_after_shop_loop_item', 'woocommerce_template_loop_product_link_close', 5 );
		remove_action( 'woocommerce_shop_loop_item_title', 'woocommerce_template_loop_product_title', 10 );
	}

	/**
	 * Produktové bloky WooCommerce (třeba Novinky v prázdném košíku) kreslí
	 * stejnou kartu jako výpis obchodu, ne svou vlastní.
	 *
	 * @param string     $html    Karta od WooCommerce.
	 * @param object     $data    Části karty od WooCommerce (nepoužité).
	 * @param WC_Product $product Produkt karty.
	 */
	public function product_grid_item( string $html, $data, WC_Product $product ): string {
		global $post;

		// Šablona karty čte globální příspěvek; WooCommerce k němu přes háček
		// the_post nastaví i globální $product.
		$post = get_post( $product->get_id() ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- restored by wp_reset_postdata() below.
		setup_postdata( $post );

		ob_start();
		wc_get_template_part( 'content', 'product' );
		$html = (string) ob_get_clean();

		wp_reset_postdata();

		return $html;
	}

	/**
	 * Plné tlačítko jen tam, kde rovnou přidá do košíku. „Výběr možností“
	 * a „Čtěte více“ vedou na detail, proto jsou obrysová.
	 */
	public function add_to_cart_args( array $args, WC_Product $product ): array {
		if ( ! $product->supports( 'ajax_add_to_cart' ) || ! $product->is_purchasable() || ! $product->is_in_stock() ) {
			$args['class'] = trim( ( $args['class'] ?? '' ) . ' btn--ghost' );
		}

		return $args;
	}

	/** Štítky kategorií nad výpisem obchodu a kategorie. */
	public function render_categories(): void {
		if ( ! is_shop() && ! is_product_category() ) {
			return;
		}

		$terms = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'parent'     => 0,
				'hide_empty' => true,
			)
		);

		if ( ! is_array( $terms ) || count( $terms ) < self::MIN_CATEGORIES ) {
			return;
		}

		$this->template->print(
			'shop/categories',
			null,
			array(
				'terms'     => $terms,
				'current'   => $this->current_category(),
				'all_url'   => wc_get_page_permalink( 'shop' ),
				'all_count' => wc_get_products(
					array(
						'status'     => 'publish',
						'visibility' => 'catalog',
						'limit'      => 1,
						'paginate'   => true,
						'return'     => 'ids',
					)
				)->total,
			)
		);
	}

	/** Nejvyšší kategorie právě zobrazené kategorie; 0 na stránce obchodu. */
	private function current_category(): int {
		if ( ! is_product_category() ) {
			return 0;
		}

		$term_id   = get_queried_object_id();
		$ancestors = get_ancestors( $term_id, 'product_cat', 'taxonomy' );

		return $ancestors ? (int) end( $ancestors ) : $term_id;
	}
}
