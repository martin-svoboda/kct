<?php
/**
 * Testy výpočtu členského příspěvku. Spouští se
 * `php tests/membership-pricing-test.php`, při chybě končí návratovým kódem 1.
 */

declare( strict_types=1 );

require_once __DIR__ . '/../src/Membership/Pricing.php';

use Kct\Membership\Pricing;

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

const PRICES = array(
	Pricing::CHILD         => 100.0,
	Pricing::JUNIOR        => 150.0,
	Pricing::ADULT         => 300.0,
	Pricing::SENIOR        => 200.0,
	Pricing::DISABLED      => 180.0,
	Pricing::FAMILY_HEAD   => 400.0,
	Pricing::FAMILY_MEMBER => 50.0,
	Pricing::MAGAZINE      => 80.0,
);

$pricing = new Pricing( 2027, PRICES );

/** Osoba narozená v daném roce, schválně až na jeho konci. */
function person( int $year, bool $magazine = false, bool $disabled = false, bool $family = false ): array {
	return array( 'birth_date' => $year . '-12-31', 'magazine' => $magazine, 'disabled' => $disabled, 'family' => $family );
}

/** Další člen rodiny plátce. */
function member( int $year, bool $magazine = false, bool $disabled = false ): array {
	return person( $year, $magazine, $disabled, true );
}

/** Součet, nebo kód chyby. */
function price( Pricing $pricing, array $persons ): float|string {
	$quote = $pricing->quote( $persons );

	return $quote['error'] ?: $quote['total'];
}

check( 'v roce členství dosáhne 18', price( $pricing, array( person( 2009 ) ) ), 100.0 );
check( 'v roce členství dosáhne 19', price( $pricing, array( person( 2008 ) ) ), 150.0 );
check( 'v roce členství dosáhne 26', price( $pricing, array( person( 2001 ) ) ), 150.0 );
check( 'v roce členství dosáhne 27', price( $pricing, array( person( 2000 ) ) ), 300.0 );
check( 'v roce členství dosáhne 61', price( $pricing, array( person( 1966 ) ) ), 300.0 );
check( 'v roce členství dosáhne 62', price( $pricing, array( person( 1965 ) ) ), 200.0 );
check( 'dospělý s průkazem platí ZdP', price( $pricing, array( person( 1980, false, true ) ) ), 180.0 );
check( 'dítě s průkazem neplatí víc než bez něj', price( $pricing, array( person( 2015, false, true ) ) ), 100.0 );
check( 'v rodině se ZdP neuplatní', price( new Pricing( 2027, array( Pricing::DISABLED => 10.0 ) + PRICES ), array( person( 1980, false, true ), member( 2015, false, true ) ) ), 450.0 );
check( 'prázdné ZdP se počítá podle věku', price( new Pricing( 2027, array( Pricing::DISABLED => null ) + PRICES ), array( person( 1980, false, true ) ) ), 300.0 );
check( 'jednotlivec s předplatným', price( $pricing, array( person( 1980, true ) ) ), 380.0 );
check( 'dva dospělí a dítě', price( $pricing, array( person( 1980 ), member( 1982 ), member( 2015 ) ) ), 500.0 );
check( 'rodič a dítě, předplatné u dítěte', price( $pricing, array( person( 1980 ), member( 2015, true ) ) ), 530.0 );
check( 'dva dospělí bez dítěte nejsou rodina', price( $pricing, array( person( 1980 ), member( 1982 ) ) ), Pricing::ERROR_FAMILY );
check( 'tři dospělí a dítě nejsou rodina', price( $pricing, array( person( 1980 ), member( 1982 ), member( 1955 ), member( 2015 ) ) ), Pricing::ERROR_FAMILY );
check( 'dva dospělí, kteří nejsou rodina, platí každý zvlášť', price( $pricing, array( person( 1980 ), person( 1982 ) ) ), 600.0 );
check( 'rodina a k ní senior zvlášť', price( $pricing, array( person( 1980 ), member( 2015 ), person( 1955 ) ) ), 650.0 );
check(
	'senior mimo rodinu se do dospělých rodiny nepočítá',
	price( $pricing, array( person( 1980 ), member( 1982 ), member( 2015 ), person( 1955 ) ) ),
	700.0
);
check( 'bez ceny předplatného se neúčtuje', price( new Pricing( 2027, array( Pricing::MAGAZINE => null ) + PRICES ), array( person( 1980, true ) ) ), 300.0 );
check(
	'řádky rodiny',
	array_column( $pricing->quote( array( person( 1980 ), member( 2015, true ) ) )['lines'], 'type' ),
	array( Pricing::FAMILY_HEAD, Pricing::FAMILY_MEMBER, Pricing::MAGAZINE )
);

check( 'do konce listopadu platí letošní rok', Pricing::year_for( '2026-11-30' ), 2026 );
check( 'od 1. prosince platí příští rok', Pricing::year_for( '2026-12-01' ), 2027 );
check( 'v lednu se rok nemění', Pricing::year_for( '2027-01-01' ), 2027 );

$lists = array( array( 'year' => '2028' ), array( 'year' => 2025 ), array( 'year' => '2027' ), array( 'year' => '' ) );

check( 'ceník z téhož roku', Pricing::list_for( $lists, 2027 )['year'], '2027' );
check( 'ceník platí, dokud ho nenahradí novější', Pricing::list_for( $lists, 2026 )['year'], 2025 );
check( 'budoucí ceník se nepoužije', Pricing::list_for( array( array( 'year' => 2028 ) ), 2027 ), array() );

echo "\n";

if ( $failed > 0 ) {
	echo "Neprošlo: $failed\n";
	exit( 1 );
}

echo "Všechno prošlo.\n";
exit( 0 );
