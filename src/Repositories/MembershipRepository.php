<?php

namespace Kct\Repositories;

use Kct\Membership\State;
use Kct\Models\MembershipModel;
use KctDeps\Wpify\Model\CustomTableRepository;

/**
 * Evidence členských přihlášek.
 *
 * Na rozdíl od akcí se weby nepřepínají: každý web sítě má vlastní tabulku
 * a přihlášky jednoho odboru druhý nevidí.
 *
 * @method MembershipModel create()
 */
class MembershipRepository extends CustomTableRepository {

	public function table_name(): string {
		return 'kct_memberships';
	}

	public function model(): string {
		return MembershipModel::class;
	}

	/** @return MembershipModel[] */
	public function find_open(): array {
		return $this->find( array( 'where' => array( 'state' => State::NEW ) ) );
	}

	public function find_by_order( int $order_id ): ?MembershipModel {
		return $this->find(
			array(
				'where' => array( 'order_id' => $order_id ),
				'limit' => 1,
			)
		)[0] ?? null;
	}

	/**
	 * Uzavře přihlášku a smaže údaje členů, jen když je pořád otevřená.
	 *
	 * Schválně ne přes save(): ta zapisuje celý řádek, takže by ze staršího
	 * modelu uzavřenou přihlášku otevřela a vrátila i smazané údaje. Podmínka
	 * na stav zároveň pustí jen prvního ze dvou souběžných zpracovatelů.
	 */
	public function close( int $id, string $state, string $by ): bool {
		return (bool) $this->db()->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$this->prefixed_table_name(),
			array(
				'state'     => $state,
				'payload'   => maybe_serialize( array() ),
				'closed_at' => time(),
				'closed_by' => $by,
			),
			array(
				'id'    => $id,
				'state' => State::NEW,
			)
		);
	}

	/** Schválně ne přes save(), ze stejného důvodu jako close(). */
	public function mark_reminded( int $id ): void {
		$this->db()->update( $this->prefixed_table_name(), array( 'reminded_at' => time() ), array( 'id' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/**
	 * Stránka přehledu od nejnovější.
	 *
	 * @param string $state Stav z State, prázdný = všechny.
	 *
	 * @return MembershipModel[]
	 */
	public function find_page( string $state, int $per_page, int $page ): array {
		$args = array(
			'order_by' => 'id DESC',
			'limit'    => $per_page,
			'offset'   => ( $page - 1 ) * $per_page,
		);

		if ( '' !== $state ) {
			$args['where'] = array( 'state' => $state );
		}

		return $this->find( $args );
	}

	/** Volat až po find_page() — ta tabulku při prvním použití založí. */
	public function count( string $state ): int {
		$sql = "SELECT COUNT(*) FROM `{$this->prefixed_table_name()}`";

		// phpcs:disable WordPress.DB -- knihovna počet řádků vrátit neumí; název tabulky je náš.
		return (int) $this->db()->get_var(
			'' === $state ? $sql : $this->db()->prepare( "$sql WHERE `state` = %s", $state )
		);
		// phpcs:enable
	}
}
