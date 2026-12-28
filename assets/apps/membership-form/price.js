/**
 * Výpočet příspěvku a čtení rodného čísla pro okamžité zobrazení ve formuláři.
 *
 * Jsou to zjednodušené protějšky PHP tříd Membership\Pricing a BirthNumber.
 * Slouží jen k zobrazení — platí vždycky výsledek ze serveru. Pravidla rodného
 * čísla se musí shodovat s BirthNumber, jinak by formulář hlásil chybu u čísla,
 * které server přijme.
 */

// Dělitelnost jedenácti i s výjimkou do roku 1985, viz BirthNumber.
function hasValidChecksum( digits, year ) {
	const remainder = Number( digits.slice( 0, 9 ) ) % 11;
	const check = Number( digits[ 9 ] );

	return (
		remainder === check ||
		( remainder === 10 && check === 0 && year <= 1985 )
	);
}

// Vrátí `{ date: 'RRRR-MM-DD', sex: 'm' | 'f' }`, nebo null u neplatného čísla.
export function readBirthNumber( input ) {
	const match = input
		.replace( /\s+/g, '' )
		.match( /^(\d{2})(\d{2})(\d{2})\/?(\d{3,4})$/ );

	if ( ! match ) {
		return null;
	}

	const yy = Number( match[ 1 ] );
	const isShort = match[ 4 ].length === 3;

	if ( isShort && yy > 53 ) {
		return null;
	}

	const year = isShort || yy >= 54 ? 1900 + yy : 2000 + yy;

	if (
		! isShort &&
		! hasValidChecksum( match.slice( 1 ).join( '' ), year )
	) {
		return null;
	}

	let month = Number( match[ 2 ] );
	let sex = 'm';

	if ( month > 50 ) {
		month -= 50;
		sex = 'f';
	}

	if ( month > 20 && year >= 2004 ) {
		month -= 20;
	}

	const date = `${ year }-${ String( month ).padStart( 2, '0' ) }-${
		match[ 3 ]
	}`;
	const parsed = new Date( date + 'T00:00:00Z' );

	// Neexistující datum JavaScript buď odmítne, nebo posune na jiný den.
	if (
		Number.isNaN( parsed.getTime() ) ||
		parsed.toISOString().slice( 0, 10 ) !== date ||
		// Švédský zápis data je RRRR-MM-DD, tedy stejný jako date.
		date > new Date().toLocaleDateString( 'sv-SE' )
	) {
		return null;
	}

	return { date, sex };
}

function category( config, age, isDisabled ) {
	const { prices } = config;
	let key = 'senior';

	if ( age <= config.childMaxAge ) {
		key = 'child';
	} else if ( age <= config.juniorMaxAge ) {
		key = 'junior';
	} else if ( age <= config.adultMaxAge ) {
		key = 'adult';
	}

	return isDisabled &&
		prices.disabled !== null &&
		prices.disabled < prices[ key ]
		? 'disabled'
		: key;
}

/**
 * @param {Object} config  Ceník ze serveru.
 * @param {Array}  persons Osoby s `birthDate`, `disabled`, `magazine` a `family`;
 *                         první je plátce a do rodiny patří, jakmile do ní patří někdo další.
 *
 * @return {{lines: Array, total: number, error: string}} Řádek má `person`, `type`
 *         a `amount`; chyba je `incomplete`, `family`, nebo prázdná.
 */
export function quote( config, persons ) {
	if ( persons.some( ( person ) => ! person.birthDate ) ) {
		return { lines: [], total: 0, error: 'incomplete' };
	}

	const { prices } = config;
	const ages = persons.map(
		( person ) => config.year - Number( person.birthDate.slice( 0, 4 ) )
	);
	const hasFamily = persons.some(
		( person, index ) => index > 0 && person.family
	);
	const inFamily = ( index ) =>
		hasFamily && ( index === 0 || persons[ index ].family );

	if ( hasFamily ) {
		const family = ages.filter( ( age, index ) => inFamily( index ) );
		const adults = family.filter(
			( age ) => age > config.juniorMaxAge
		).length;

		if ( adults > config.maxAdults || adults === family.length ) {
			return { lines: [], total: 0, error: 'family' };
		}
	}

	const lines = [];

	persons.forEach( ( person, index ) => {
		let type = category( config, ages[ index ], person.disabled );

		if ( inFamily( index ) ) {
			type = index === 0 ? 'family_head' : 'family_member';
		}

		lines.push( { person: index, type, amount: prices[ type ] } );

		if ( prices.magazine !== null && person.magazine ) {
			lines.push( {
				person: index,
				type: 'magazine',
				amount: prices.magazine,
			} );
		}
	} );

	return {
		lines,
		total: lines.reduce( ( sum, line ) => sum + line.amount, 0 ),
		error: '',
	};
}

/**
 * Rozloží adresu z našeptávače RÚIAN, třeba „Hlavní 128/3, Dolní Lhota,
 * 25201 Dolní Lhota“, „č.p. 8, 67974 Dolní Lhota“ nebo „Horní Lhota č.ev. 5,
 * 67974 Dolní Lhota“.
 *
 * @param {string} text Návrh adresy z RÚIAN.
 *
 * @return {Object|null} Hodnoty polí adresy, nebo null, když text nejde přečíst.
 */
export function readAddress( text ) {
	const parts = text.split( ', ' );
	const place = ( parts.pop() || '' ).match( /^(\d{3})\s?(\d{2}) (.+)$/ );
	const head = parts.shift() || '';
	// Bez ulice: „č.p. 8“, „č.ev. 8“, případně s částí obce před tím.
	const noStreet = head.match( /^(?:(.+) )?č\.(p|ev)\. (\d+)$/ );
	const numbered = noStreet
		? null
		: head.match( /^(.+?) (\d+)(?:\/(\w+))?$/ );

	if ( ! place || ! ( numbered || noStreet ) ) {
		return null;
	}

	const cityPart = parts.join( ', ' );
	// Kde obec ulice nemá, píše se místo ulice název části obce nebo obce.
	const street = numbered
		? numbered[ 1 ]
		: noStreet[ 1 ] || cityPart || place[ 3 ];
	let houseNumber = numbered ? numbered[ 2 ] : noStreet[ 3 ];

	if ( noStreet && noStreet[ 2 ] === 'ev' ) {
		houseNumber = 'ev. ' + houseNumber;
	}

	return {
		street,
		house_number: houseNumber,
		orientation_number: numbered && numbered[ 3 ] ? numbered[ 3 ] : '',
		city_part: cityPart,
		postcode: `${ place[ 1 ] } ${ place[ 2 ] }`,
		city: place[ 3 ],
		country: 'CZ',
	};
}
