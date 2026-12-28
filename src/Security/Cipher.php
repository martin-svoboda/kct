<?php

namespace Kct\Security;

/**
 * Šifrování údajů, které musí ležet v databázi a nesmí z ní jít přečíst.
 *
 * Klíč se odvozuje ze solí ve wp-config.php. Chrání to před jediným, ale
 * nejběžnějším únikem: zálohou databáze. Kdo má i wp-config.php, má stejně
 * všechno — a proti tomu tahle vrstva nechrání a chránit nemá.
 *
 * Bez rozšíření openssl se **nešifruje a nevrací se nic**. Co v takové chvíli
 * udělat, rozhoduje volající: token služby se dá uložit čitelně, rodné číslo ne.
 */
final class Cipher {
	const METHOD = 'aes-256-cbc';

	private const IV_LENGTH = 16;

	public function is_available(): bool {
		return function_exists( 'openssl_encrypt' );
	}

	/**
	 * @return array{enc:string,value:string}|null Null, když šifrovat nejde.
	 */
	public function encrypt( string $plain ): ?array {
		if ( ! $this->is_available() ) {
			return null;
		}

		$iv     = random_bytes( self::IV_LENGTH );
		$cipher = openssl_encrypt( $plain, self::METHOD, $this->key(), OPENSSL_RAW_DATA, $iv );

		if ( false === $cipher ) {
			return null;
		}

		return array(
			'enc'   => self::METHOD,
			'value' => base64_encode( $iv . $cipher ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions -- binární data do textového sloupce.
		);
	}

	/**
	 * @param array $stored Hodnota z encrypt().
	 *
	 * @return string Prázdný řetězec, když se hodnota rozšifrovat nedá — třeba
	 *                proto, že se ve wp-config.php změnily soli.
	 */
	public function decrypt( array $stored ): string {
		if ( self::METHOD !== ( $stored['enc'] ?? '' ) || ! $this->is_available() ) {
			return '';
		}

		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions -- protějšek encrypt().
		$raw = base64_decode( (string) ( $stored['value'] ?? '' ), true );

		if ( false === $raw || strlen( $raw ) <= self::IV_LENGTH ) {
			return '';
		}

		$plain = openssl_decrypt(
			substr( $raw, self::IV_LENGTH ),
			self::METHOD,
			$this->key(),
			OPENSSL_RAW_DATA,
			substr( $raw, 0, self::IV_LENGTH )
		);

		return false === $plain ? '' : $plain;
	}

	/**
	 * Soli jsou v každé instalaci jiné a mimo databázi — přesně to, co se od
	 * klíče čeká.
	 */
	private function key(): string {
		$salt = ( defined( 'AUTH_KEY' ) ? AUTH_KEY : '' ) . ( defined( 'SECURE_AUTH_KEY' ) ? SECURE_AUTH_KEY : '' );

		return hash( 'sha256', $salt, true );
	}
}
