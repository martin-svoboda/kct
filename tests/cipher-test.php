<?php
/**
 * Testy šifrování. Spouští se `php tests/cipher-test.php`, při chybě končí
 * návratovým kódem 1.
 */

declare( strict_types=1 );

define( 'AUTH_KEY', 'prvni-sul' );
define( 'SECURE_AUTH_KEY', 'druha-sul' );

require_once __DIR__ . '/../src/Security/Cipher.php';

use Kct\Security\Cipher;

$failed = 0;

function check( string $name, mixed $actual, mixed $expected ): void {
	global $failed;

	if ( $actual === $expected ) {
		echo "OK    $name\n";

		return;
	}

	$failed ++;
	echo "CHYBA $name\n";
	echo '      čekáno:  ' . var_export( $expected, true ) . "\n";
	echo '      dostal:  ' . var_export( $actual, true ) . "\n";
}

$cipher = new Cipher();
$stored = $cipher->encrypt( 'Žluťoučký kůň 801231' );

check( 'tam a zpět', $cipher->decrypt( $stored ), 'Žluťoučký kůň 801231' );
check( 'v uložené hodnotě není čitelný text', str_contains( base64_decode( $stored['value'] ), '801231' ), false );
check( 'dvakrát totéž dá jiný výsledek', $stored['value'] === $cipher->encrypt( 'Žluťoučký kůň 801231' )['value'], false );
check( 'prázdný záznam', $cipher->decrypt( array() ), '' );
check( 'poškozený záznam', $cipher->decrypt( array( 'enc' => Cipher::METHOD, 'value' => 'xx' ) ), '' );
check( 'nešifrovaný záznam se nevydá', $cipher->decrypt( array( 'enc' => 'none', 'value' => 'tajne' ) ), '' );

// Formát, ve kterém leží tokeny uložené staršími verzemi šablony.
$iv     = str_repeat( 'a', 16 );
$legacy = array(
	'enc'   => 'aes-256-cbc',
	'value' => base64_encode( $iv . openssl_encrypt( 'token', 'aes-256-cbc', hash( 'sha256', AUTH_KEY . SECURE_AUTH_KEY, true ), OPENSSL_RAW_DATA, $iv ) ),
);
check( 'dřív uložený token', $cipher->decrypt( $legacy ), 'token' );

echo "\n";

if ( $failed > 0 ) {
	echo "Neprošlo: $failed\n";
	exit( 1 );
}

echo "Všechno prošlo.\n";
exit( 0 );
