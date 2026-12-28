<?php

namespace Kct\Models;

use KctDeps\Wpify\Model\Attributes\Column;
use KctDeps\Wpify\Model\Model;

/**
 * Členská přihláška v evidenci webu.
 *
 * Jméno, částka ani stav platby tu nejsou schválně: patří objednávce a druhá
 * kopie by se s ní rozešla.
 */
class MembershipModel extends Model {
	#[Column( type: Column::INT, auto_increment: true, primary_key: true )]
	public int $id = 0;

	#[Column( type: Column::BIGINT )]
	public int $order_id = 0;

	/** Jeden ze State. Nastavuje se při založení, výchozí hodnotu textu knihovna neuloží. */
	#[Column( type: Column::VARCHAR, params: 20 )]
	public string $state = '';

	/** Rok členství. */
	#[Column( type: Column::INT )]
	public int $year = 0;

	/** Údaje všech osob zašifrované přes Security\Cipher. Po uzavření přihlášky prázdné. */
	#[Column( type: Column::TEXT )]
	public array $payload = array();

	/** Odeslání formuláře. Souhlas se stanovami přichází až na platební stránce, zapisuje se k objednávce. */
	#[Column( type: Column::BIGINT )]
	public int $created_at = 0;

	#[Column( type: Column::BIGINT )]
	public int $closed_at = 0;

	/** E-mail toho, kdo přihlášku uzavřel. Prázdné, když ji uzavřel web sám. */
	#[Column( type: Column::VARCHAR, params: 190 )]
	public string $closed_by = '';

	/** Poslední připomínka zpracovatelům. */
	#[Column( type: Column::BIGINT )]
	public int $reminded_at = 0;
}
