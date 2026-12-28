<?php

namespace Kct\Features;

use Kct\Admin\MembershipTable;
use Kct\Membership\Applications;
use Kct\Membership\Config;
use Kct\Membership\ReviewPresenter;
use Kct\Models\MembershipModel;
use Kct\Repositories\MembershipRepository;
use WC_Order;

/**
 * KČT → Přihlášky: výpis a detail pro toho, kdo má účet na webu.
 *
 * Detail je tentýž jako pod odkazem z e-mailu, jen místo hesla stačí oprávnění.
 */
class MembershipOverview {
	const SLUG = 'kct-prihlasky';

	const ID_ARG = 'prihlaska';

	public function __construct(
		private Config $config,
		private Applications $applications,
		private MembershipRepository $repository,
		private ReviewPresenter $presenter
	) {
		$this->setup();
	}

	public function setup(): void {
		if ( $this->config->is_set_up() ) {
			add_action( 'admin_menu', array( $this, 'add_page' ) );
			add_action( 'woocommerce_admin_order_data_after_order_details', array( $this, 'link_from_order' ) );
		}
	}

	public static function url( array $args = array() ): string {
		return add_query_arg( array_merge( array( 'page' => self::SLUG ), $args ), admin_url( 'admin.php' ) );
	}

	public function add_page(): void {
		// Nadřazené menu vidí, kdo umí psát obsah. Role Evidence členů to neumí,
		// WordPress jí proto ukáže Přihlášky jako samostatnou položku menu.
		$hook = current_user_can( AdminMenu::CAPABILITY )
			? add_submenu_page( AdminMenu::SLUG, __( 'Členské přihlášky', 'kct' ), __( 'Přihlášky', 'kct' ), Membership::CAPABILITY, self::SLUG, array( $this, 'render' ), 50 )
			: add_menu_page( __( 'Členské přihlášky', 'kct' ), __( 'Přihlášky', 'kct' ), Membership::CAPABILITY, self::SLUG, array( $this, 'render' ), 'dashicons-id-alt', AdminMenu::POSITION );

		if ( $hook ) {
			add_action( 'load-' . $hook, array( $this, 'handle' ) );
		}
	}

	/** Akce se provede před výpisem stránky, aby se po ní dalo přesměrovat. */
	public function handle(): void {
		$application = $this->current();

		if ( ! $application || ! current_user_can( Membership::CAPABILITY ) ) {
			return;
		}

		$done = $this->presenter->handle( $application, wp_get_current_user()->user_email );

		if ( null !== $done ) {
			wp_safe_redirect(
				self::url(
					array(
						self::ID_ARG                => $application->id,
						ReviewPresenter::RESULT_ARG => $done ? 'ok' : 'chyba',
					)
				)
			);
			exit;
		}
	}

	public function render(): void {
		if ( ! current_user_can( Membership::CAPABILITY ) ) {
			wp_die( esc_html__( 'Na tuhle stránku nemáte přístup.', 'kct' ) );
		}

		$application = $this->current();

		echo '<div class="wrap">';

		if ( $application ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- jen hláška po akci.
			$result = sanitize_key( wp_unslash( $_GET[ ReviewPresenter::RESULT_ARG ] ?? '' ) );

			printf( '<p><a href="%s">%s</a>', esc_url( self::url() ), esc_html__( '← Zpět na přihlášky', 'kct' ) );
			$this->link_to_order( $application );
			echo '</p>';
			echo '<style>.kct-review table{max-width:46rem;width:100%;background:#fff;border-collapse:collapse}.kct-review th,.kct-review td{padding:.4rem .6rem;border:1px solid #dcdcde;text-align:left}.kct-review__actions{display:flex;flex-wrap:wrap;gap:.75rem;margin-top:1.5rem}.kct-review__notice{padding:.6rem 1rem;border-left:4px solid #00a32a;background:#fff}.kct-review__notice--error{border-color:#d63638}</style>';
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- šablona si výstup escapuje sama.
			echo $this->presenter->render( $application, self::url( array( self::ID_ARG => $application->id ) ), $result );
		} else {
			$this->render_list();
		}

		echo '</div>';
	}

	/** Odkaz na přihlášku v údajích objednávky. */
	public function link_from_order( WC_Order $order ): void {
		$application = current_user_can( Membership::CAPABILITY ) ? $this->applications->find_by_order( $order ) : null;

		if ( $application ) {
			printf(
				'<p class="form-field form-field-wide"><a href="%s">%s</a></p>',
				esc_url( self::url( array( self::ID_ARG => $application->id ) ) ),
				esc_html__( 'Členská přihláška', 'kct' )
			);
		}
	}

	/** Role Evidence členů objednávky neotevře, odkaz jí proto nepatří. */
	private function link_to_order( MembershipModel $application ): void {
		// phpcs:ignore WordPress.WP.Capabilities.Unknown -- oprávnění WooCommerce.
		$order = current_user_can( 'edit_shop_orders' ) ? $this->applications->order( $application ) : null;

		if ( $order ) {
			printf( ' | <a href="%s">%s</a>', esc_url( $order->get_edit_order_url() ), esc_html__( 'Objednávka v obchodě', 'kct' ) );
		}
	}

	private function render_list(): void {
		if ( ! class_exists( 'WP_List_Table' ) ) {
			require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
		}

		printf( '<h1>%s</h1>', esc_html__( 'Členské přihlášky', 'kct' ) );

		if ( ! $this->config->is_open() ) {
			printf( '<div class="notice notice-info inline"><p>%s</p></div>', esc_html__( 'Nové přihlášky se teď nepřijímají. Příjem se zapíná v KČT → Nastavení → Členství.', 'kct' ) );
		}

		$table = new MembershipTable( $this->repository, $this->applications );
		$table->prepare_items();
		$table->views();
		$table->display();
	}

	private function current(): ?MembershipModel {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- jen výběr záznamu k zobrazení.
		return $this->applications->find( absint( $_GET[ self::ID_ARG ] ?? 0 ) );
	}
}
