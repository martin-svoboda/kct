<?php
/**
 * Testy kontroly členské přihlášky. Spouští se
 * `php tests/membership-application-test.php`, při chybě končí kódem 1.
 *
 * Funkce WordPressu a WooCommerce zastupují náhrady níž — test hlídá pravidla
 * přihlášky, ne knihovny.
 */

declare( strict_types=1 );

function __( string $text, string $domain = '' ): string {
	return $text;
}

function sanitize_text_field( string $text ): string {
	return trim( strip_tags( $text ) );
}

function sanitize_email( string $email ): string {
	return $email;
}

function is_email( string $email ): bool {
	return false !== filter_var( $email, FILTER_VALIDATE_EMAIL );
}

class WC_Validation {
	public static function is_postcode( string $postcode, string $country ): bool {
		return 'CZ' !== $country || 1 === preg_match( '/^\d{3}\s?\d{2}$/', $postcode );
	}

	public static function is_phone( string $phone ): bool {
		return 1 === preg_match( '/^[\d\s+()-]+$/', $phone );
	}
}

require_once __DIR__ . '/../src/Membership/Sex.php';
require_once __DIR__ . '/../src/Membership/BirthNumber.php';
require_once __DIR__ . '/../src/Membership/ApplicationForm.php';

use Kct\Membership\ApplicationForm;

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

/** Správně vyplněná přihláška jednotlivce; test v ní mění jen to, co zkouší. */
function application( array $person = array(), array $rest = array() ): array {
	return array_replace_recursive(
		array(
			'persons' => array(
				array_merge(
					array(
						'first_name'   => 'Jan',
						'last_name'    => 'Vzorek',
						'citizenship'  => 'CZ',
						'birth_number' => '480229123',
						'sex'          => 'm',
						'email'        => 'jan@example.com',
						'street'       => 'Dolní Lhota',
						'house_number' => '1',
						'city'         => 'Dolní Lhota',
						'postcode'     => '110 00',
						'country'      => 'CZ',
					),
					$person
				),
			),
		),
		$rest
	);
}

/** Další osoba se stejnou adresou jako první. */
function second( array $person = array() ): array {
	return array_merge(
		array(
			'first_name'   => 'Petr',
			'last_name'    => 'Vzorek',
			'citizenship'  => 'CZ',
			'birth_number' => '150622/1002',
			'sex'          => 'm',
			'email'        => 'petr@example.com',
			'same_address' => true,
		),
		$person
	);
}

function errors( array $input ): array {
	return array_keys( ( new ApplicationForm() )->parse( $input, array( 'CZ', 'SK' ), '2026-12-10' )['errors'] );
}

function data( array $input ): array {
	return ( new ApplicationForm() )->parse( $input, array( 'CZ', 'SK' ), '2026-12-10' )['data'];
}

$child = array( 'birth_number' => '150622/1002' );

check( 'správná přihláška', errors( application() ), array() );
check( 'z rodného čísla se doplní datum', array_slice( data( application() )['persons'][0], 5, 2 ), array( 'birth_number' => '480229/123', 'birth_date' => '1948-02-29' ) );
check( 'pohlaví si člověk vybírá sám, i proti rodnému číslu', data( application( array( 'sex' => 'x' ) ) )['persons'][0]['sex'], 'x' );
check( 'neznámé pohlaví neprojde', errors( application( array( 'sex' => 'z' ) ) ), array( 'persons.0.sex' ) );
check(
	'prázdný formulář hlásí všechna povinná pole',
	errors( array() ),
	array( 'persons.0.first_name', 'persons.0.last_name', 'persons.0.citizenship', 'persons.0.sex', 'persons.0.email', 'persons.0.birth_number', 'persons.0.street', 'persons.0.house_number', 'persons.0.city', 'persons.0.country' )
);
check( 'neplatné rodné číslo', errors( application( array( 'birth_number' => '800115/0000' ) ) ), array( 'persons.0.birth_number' ) );
check( 'bez rodného čísla přihláška neprojde', errors( application( array( 'birth_number' => '' ) ) ), array( 'persons.0.birth_number' ) );
check( 'ani s datem narození místo rodného čísla', errors( application( array( 'birth_number' => '', 'no_birth_number' => true, 'birth_date' => '1990-05-01' ) ) ), array( 'persons.0.birth_number' ) );
check( 'dítě bez zástupce', errors( application( $child ) ), array( 'guardian' ) );
check( 'dítě se zástupcem', errors( application( $child, array( 'guardian' => 'Jana Vzorková' ) ) ), array() );
check( 'patnáct let dnes už zástupce nepotřebuje', errors( application( array( 'birth_number' => '111210/1001' ) ) ), array() );
check( 'zástupce dospělého se zahodí', data( application( array(), array( 'guardian' => 'Někdo' ) ) )['guardian'], '' );
check( 'dítě s dalšími osobami zástupce nepotřebuje', errors( application( array(), array( 'persons' => array( 1 => second() ) ) ) ), array() );
check( 'e-mail je povinný u každé osoby', errors( application( array(), array( 'persons' => array( 1 => second( array( 'email' => '' ) ) ) ) ) ), array( 'persons.1.email' ) );
check( 'stejná adresa se převezme od první osoby', data( application( array(), array( 'persons' => array( 1 => second() ) ) ) )['persons'][1]['postcode'], '110 00' );
check(
	'bez stejné adresy se vyplňuje celá',
	errors( application( array(), array( 'persons' => array( 1 => second( array( 'same_address' => false ) ) ) ) ) ),
	array( 'persons.1.street', 'persons.1.house_number', 'persons.1.city', 'persons.1.country' )
);
check( 'první osoba adresu převzít nemůže', errors( application( array( 'same_address' => true, 'street' => '' ) ) ), array( 'persons.0.street' ) );
check( 'první osoba je v rodině jen přes ostatní', data( application( array( 'family' => true ) ) )['persons'][0]['family'], false );
check( 'rodina musí být true, ne text', data( application( array(), array( 'persons' => array( 1 => second( array( 'family' => 'ano' ) ) ) ) ) )['persons'][1]['family'], false );
check( 'špatné PSČ', errors( application( array( 'postcode' => '12' ) ) ), array( 'persons.0.postcode' ) );
check( 'špatný telefon', errors( application( array( 'phone' => 'abc' ) ) ), array( 'persons.0.phone' ) );
check( 'pole místo textu neprojde', errors( application( array( 'first_name' => array( 'x' ) ) ) ), array( 'persons.0.first_name' ) );

echo "\n";

if ( $failed > 0 ) {
	echo "Neprošlo: $failed\n";
	exit( 1 );
}

echo "Všechno prošlo.\n";
exit( 0 );
