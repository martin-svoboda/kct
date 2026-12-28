<?php

namespace Kct\Admin;

use Kct\Features\MembershipOverview;
use Kct\Membership\Applications;
use Kct\Membership\State;
use Kct\Models\MembershipModel;
use Kct\Repositories\MembershipRepository;
use WP_List_Table;

/**
 * Tabulka členských přihlášek. Jméno, částku i platbu bere z objednávky.
 */
class MembershipTable extends WP_List_Table {
	const PER_PAGE = 30;

	const STATE_ARG = 'stav';

	private string $state;

	public function __construct(
		private MembershipRepository $repository,
		private Applications $applications
	) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- jen filtr výpisu.
		$state       = sanitize_key( wp_unslash( $_GET[ self::STATE_ARG ] ?? '' ) );
		$this->state = isset( State::labels()[ $state ] ) ? $state : '';

		parent::__construct(
			array(
				'singular' => 'prihlaska',
				'plural'   => 'prihlasky',
				'ajax'     => false,
			)
		);
	}

	public function get_columns(): array {
		return array(
			'number'  => __( 'Číslo', 'kct' ),
			'payer'   => __( 'Plátce', 'kct' ),
			'year'    => __( 'Rok', 'kct' ),
			'amount'  => __( 'Částka', 'kct' ),
			'payment' => __( 'Platba', 'kct' ),
			'state'   => __( 'Zpracování', 'kct' ),
			'created' => __( 'Podáno', 'kct' ),
		);
	}

	public function prepare_items(): void {
		$this->_column_headers = array( $this->get_columns(), array(), array() );
		$this->items           = $this->repository->find_page( $this->state, self::PER_PAGE, $this->get_pagenum() );

		$this->set_pagination_args(
			array(
				'total_items' => $this->repository->count( $this->state ),
				'per_page'    => self::PER_PAGE,
			)
		);
	}

	public function no_items(): void {
		esc_html_e( 'Žádná přihláška.', 'kct' );
	}

	protected function get_views(): array {
		$views = array();

		foreach ( array_merge( array( '' => __( 'Všechny', 'kct' ) ), State::labels() ) as $state => $label ) {
			$views[ '' === $state ? 'all' : $state ] = sprintf(
				'<a href="%s"%s>%s <span class="count">(%s)</span></a>',
				esc_url( MembershipOverview::url( $state ? array( self::STATE_ARG => $state ) : array() ) ),
				$state === $this->state ? ' class="current" aria-current="page"' : '',
				esc_html( $label ),
				esc_html( number_format_i18n( $this->repository->count( $state ) ) )
			);
		}

		return $views;
	}

	/**
	 * @param MembershipModel $item
	 * @param string          $column_name
	 */
	protected function column_default( $item, $column_name ): string {
		$order = $this->applications->order( $item );

		switch ( $column_name ) {
			case 'number':
				return sprintf(
					'<a href="%s"><strong>%s</strong></a>',
					esc_url( MembershipOverview::url( array( MembershipOverview::ID_ARG => $item->id ) ) ),
					esc_html( $order ? $order->get_order_number() : $item->order_id )
				);
			case 'payer':
				return $order ? esc_html( $order->get_formatted_billing_full_name() ) : esc_html__( 'objednávka je smazaná', 'kct' );
			case 'year':
				return esc_html( $item->year );
			case 'amount':
				return $order ? wp_kses_post( $order->get_formatted_order_total() ) : '';
			case 'payment':
				return $order ? esc_html( wc_get_order_status_name( $order->get_status() ) ) : '';
			case 'state':
				return esc_html( State::labels()[ $item->state ] ?? '' );
			case 'created':
				return esc_html( wp_date( 'j. n. Y H:i', $item->created_at ) );
		}

		return '';
	}
}
