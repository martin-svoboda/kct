<?php
/**
 * Testy rodného čísla. Spouští se `php tests/birth-number-test.php`, při chybě
 * končí návratovým kódem 1.
 *
 * Čísla jsou dopočítaná tak, aby prošla pravidlem, žádné nepatří konkrétnímu
 * člověku ze seznamu členů.
 */

declare( strict_types=1 );

require_once __DIR__ . '/../src/Membership/Sex.php';
require_once __DIR__ . '/../src/Membership/BirthNumber.php';

use Kct\Membership\BirthNumber;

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

/** Doplní k prvním devíti číslicím kontrolní. */
function with_check_digit( string $nine ): string {
	return $nine . ( (int) $nine % 11 % 10 );
}

/** Zkrácený výsledek: datum a pohlaví, nebo null. */
function read( string $input ): ?string {
	$number = BirthNumber::parse( $input, '2026-12-10' );

	return $number ? $number->birth_date() . ' ' . $number->sex() : null;
}

/** Devět číslic s požadovaným zbytkem po dělení jedenácti. */
function nine_with_remainder( string $six, int $remainder ): string {
	for ( $i = 0; $i < 1000; $i ++ ) {
		$nine = $six . str_pad( (string) $i, 3, '0', STR_PAD_LEFT );

		if ( (int) $nine % 11 === $remainder ) {
			return $nine;
		}
	}

	throw new RuntimeException( 'Nenalezeno.' );
}

$man = with_check_digit( nine_with_remainder( '800115', 3 ) );

check( 'muž', read( $man ), '1980-01-15 m' );
check( 'muž s lomítkem a mezerami', read( ' ' . substr( $man, 0, 6 ) . ' / ' . substr( $man, 6 ) ), '1980-01-15 m' );
check( 'jednotný zápis', BirthNumber::parse( $man, '2026-12-10' )->number(), substr( $man, 0, 6 ) . '/' . substr( $man, 6 ) );
check( 'žena', read( with_check_digit( nine_with_remainder( '905220', 4 ) ) ), '1990-02-20 f' );
check( 'dítě po roce 2000', read( with_check_digit( nine_with_remainder( '150630', 5 ) ) ), '2015-06-30 m' );
check( 'muž od roku 2004 s měsícem +20', read( with_check_digit( nine_with_remainder( '102505', 6 ) ) ), '2010-05-05 m' );
check( 'žena od roku 2004 s měsícem +70', read( with_check_digit( nine_with_remainder( '107505', 7 ) ) ), '2010-05-05 f' );
check( 'měsíc +20 před rokem 2004 neplatí', read( with_check_digit( nine_with_remainder( '802505', 6 ) ) ), null );
check( 'devítimístné do roku 1953', read( '480229123' ), '1948-02-29 m' );
check( 'devítimístné po roce 1953 neplatí', read( '540101123' ), null );
check( 'stará výjimka do roku 1985', read( nine_with_remainder( '700707', 10 ) . '0' ), '1970-07-07 m' );
check( 'stará výjimka po roce 1985 neplatí', read( nine_with_remainder( '900707', 10 ) . '0' ), null );
check( 'špatná kontrolní číslice', read( substr( $man, 0, 9 ) . ( ( (int) $man[9] + 1 ) % 10 ) ), null );
check( 'neexistující den', read( with_check_digit( nine_with_remainder( '810229', 3 ) ) ), null );
check( 'datum v budoucnu', read( with_check_digit( nine_with_remainder( '271201', 3 ) ) ), null );
check( 'málo číslic', read( '80011512' ), null );
check( 'text', read( 'abc' ), null );

echo "\n";

if ( $failed > 0 ) {
	echo "Neprošlo: $failed\n";
	exit( 1 );
}

echo "Všechno prošlo.\n";
exit( 0 );
