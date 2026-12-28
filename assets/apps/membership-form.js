/**
 * Členská přihláška: další osoby, průběžný příspěvek, našeptávač adres
 * a odeslání.
 *
 * Psáno řetězením `.then()`, ne `async/await`: build převádí async na
 * regenerator, jehož běhové prostředí se do balíčku nepřidává.
 */
import '../styles/membership-form.scss';
import { quote, readAddress, readBirthNumber } from './membership-form/price';

const ADDRESS_MIN_LENGTH = 3;
// Pole, ze kterých se skládá dotaz na adresu a která návrhy nabízejí.
const ADDRESS_INPUTS = [ 'street', 'house_number', 'city' ];
const ADDRESS_DELAY = 300;
const BIRTH_NUMBER_DELAY = 200;

function field( root, name ) {
	return root.querySelector( `[data-field="${ name }"]` );
}

function values( root ) {
	const result = {};

	root.querySelectorAll( '[data-field]' ).forEach( ( input ) => {
		if ( input.type === 'radio' ) {
			if ( input.checked || ! ( input.dataset.field in result ) ) {
				result[ input.dataset.field ] = input.checked
					? input.value
					: '';
			}
		} else {
			result[ input.dataset.field ] =
				input.type === 'checkbox' ? input.checked : input.value.trim();
		}
	} );

	return result;
}

function wrapOf( input ) {
	return input.closest( '[data-wrap]' );
}

function toggle( root, name, isVisible ) {
	root.querySelector( `[data-wrap="${ name }"]` ).hidden = ! isVisible;
}

// Je osoba mladší, než kolik smí podat přihlášku sama?
function needsGuardian( birthDate, age ) {
	if ( ! birthDate ) {
		return false;
	}

	const limit = new Date();
	limit.setFullYear( limit.getFullYear() - age );

	// Švédský zápis data je RRRR-MM-DD, tedy stejný jako birthDate.
	return birthDate > limit.toLocaleDateString( 'sv-SE' );
}

// Přepis na stejný text by čtečka ohlásila znovu při každém stisku klávesy.
function setText( node, text ) {
	if ( node.textContent !== text ) {
		node.textContent = text;
	}
}

function fullName( data ) {
	return [ data.first_name, data.last_name ].filter( Boolean ).join( ' ' );
}

function setup( form ) {
	const config = JSON.parse(
		form.querySelector( '[data-config]' ).textContent
	);
	const persons = form.querySelector( '[data-persons]' );
	const template = form.querySelector( '[data-person-template]' );
	const addButton = form.querySelector( '[data-add-person]' );
	const submits = Array.from( form.querySelectorAll( '[data-submit]' ) );
	const alertBox = form.querySelector( '[data-alert]' );
	const lines = form.querySelector( '[data-lines]' );
	const pending = form.querySelector( '[data-pending]' );
	const totals = form.querySelectorAll( '[data-total]' );
	const submitLabel = submits[ 0 ].textContent;
	const root = form.querySelector( '[data-scope="root"]' );
	const money = new Intl.NumberFormat( config.locale, {
		style: 'currency',
		currency: config.currency,
		minimumFractionDigits: 0,
	} );
	let nextIndex = 1;
	// Vypisuje hlavní hláška chybná pole? Jinak v ní stojí obecná chyba.
	let isAlertList = false;

	const personNodes = () =>
		Array.from( persons.querySelectorAll( '[data-person]' ) );

	// Adresa první osoby jedním řádkem, jak ji vypisuje „Bydlí na stejné adrese“.
	function payerAddress() {
		const payer = personNodes()[ 0 ];
		const data = values( payer );

		if ( ! data.street || ! data.city ) {
			return '';
		}

		const country = field( payer, 'country' );
		const number = [ data.house_number, data.orientation_number ]
			.filter( Boolean )
			.join( '/' );

		return [
			[ data.street, number ].filter( Boolean ).join( ' ' ),
			[ data.postcode, data.city ].filter( Boolean ).join( ' ' ),
			country.options[ country.selectedIndex ].text,
		]
			.filter( Boolean )
			.join( ', ' );
	}

	function readPerson( person, index ) {
		const data = values( person );
		const birth = readBirthNumber( data.birth_number );

		setText(
			person.querySelector( '[data-born]' ),
			birth
				? config.messages.born.replace(
						'%s',
						new Date( birth.date ).toLocaleDateString(
							config.locale,
							{ timeZone: 'UTC' }
						)
				  )
				: ''
		);

		// Pohlaví se předvyplní z rodného čísla, dokud ho člověk sám nezmění.
		if ( birth && birth.sex && ! person.dataset.sexChosen ) {
			person
				.querySelectorAll( '[data-field="sex"]' )
				.forEach( ( radio ) => {
					radio.checked = radio.value === birth.sex;
				} );
			clearError( field( person, 'sex' ) );
		}

		if ( index > 0 ) {
			const isSame = data.same_address;
			const payer = fullName( values( personNodes()[ 0 ] ) );

			// Jméno první osoby u rodiny a u stejné adresy.
			person
				.querySelectorAll( '[data-payer-name]' )
				.forEach( ( node ) => {
					if ( ! node.dataset.fallback ) {
						node.dataset.fallback = node.textContent;
					}

					let text = node.dataset.fallback;

					if ( payer ) {
						text = node.dataset.template
							? node.dataset.template.replace( '%s', payer )
							: payer;
					}

					setText( node, text );
				} );

			setText(
				person.querySelector( '[data-person-title]' ),
				fullName( data ) || config.messages.person
			);
			person.querySelector( '[data-address]' ).hidden = isSame;
			setText(
				person.querySelector( '[data-same-address]' ),
				isSame ? payerAddress() : ''
			);
		}

		return {
			name: fullName( data ),
			birthDate: birth ? birth.date : '',
			disabled: data.disabled,
			magazine: !! data.magazine,
			family: !! data.family,
		};
	}

	function renderLines( people, result ) {
		lines.textContent = '';

		result.lines.forEach( ( line ) => {
			const item = document.createElement( 'li' );
			const label = document.createElement( 'span' );
			const name = document.createElement( 'strong' );
			const sub = document.createElement( 'span' );
			const amount = document.createElement( 'span' );
			const person =
				people[ line.person ].name ||
				`${ config.messages.person } ${ line.person + 1 }`;
			const isMagazine = line.type === 'magazine';

			name.textContent = isMagazine ? config.types.magazine : person;
			sub.textContent = isMagazine ? person : config.types[ line.type ];
			amount.textContent = money.format( line.amount );
			label.append( name, sub );
			item.append( label, amount );
			lines.appendChild( item );
		} );
	}

	function refresh() {
		const nodes = personNodes();
		const people = nodes.map( readPerson );
		const result = quote( config, people );
		let message = '';

		toggle(
			root,
			'guardian',
			people.length === 1 &&
				needsGuardian( people[ 0 ].birthDate, config.guardianAge )
		);

		if ( result.error ) {
			message =
				result.error === 'family'
					? config.messages.family
					: pending.dataset.text;
		}

		renderLines( people, result );
		pending.hidden = ! message;
		setText( pending, message );
		totals.forEach( ( total ) =>
			setText( total, result.error ? '–' : money.format( result.total ) )
		);

		addButton.hidden = nodes.length >= config.maxPersons;
	}

	function clearErrors() {
		isAlertList = false;
		alertBox.hidden = true;
		form.querySelectorAll( '[data-error]' ).forEach( ( node ) => {
			node.hidden = true;
			node.textContent = '';
		} );
		form.querySelectorAll( '[aria-invalid]' ).forEach( ( input ) =>
			input.removeAttribute( 'aria-invalid' )
		);
	}

	// Volá se i po vyplnění skriptem, to událost `input` nevyvolá.
	function clearError( input ) {
		if ( ! input.hasAttribute( 'aria-invalid' ) ) {
			return;
		}

		const wrap = wrapOf( input );

		wrap.querySelectorAll( '[aria-invalid]' ).forEach( ( node ) =>
			node.removeAttribute( 'aria-invalid' )
		);
		wrap.querySelector( '[data-error]' ).hidden = true;
		updateAlert();
	}

	function showError( input, text ) {
		const wrap = wrapOf( input );
		const message = wrap.querySelector( '[data-error]' );

		message.textContent = text;
		message.hidden = false;
		wrap.querySelectorAll(
			`[data-field="${ input.dataset.field }"]`
		).forEach( ( node ) => node.setAttribute( 'aria-invalid', 'true' ) );
		updateAlert();
	}

	// Klíč chyby (`persons.0.email`, `guardian`) → pole ve formuláři.
	function findInput( path ) {
		const parts = path.split( '.' );

		if ( parts[ 0 ] === 'persons' ) {
			const person = personNodes()[ Number( parts[ 1 ] ) ];

			return person ? field( person, parts[ 2 ] ) : null;
		}

		return field( root, path );
	}

	// Odkaz z chybové hlášky na pole: „rodné číslo (Tomáš Dvořák)“.
	function errorLink( input ) {
		const wrap = wrapOf( input );
		const target = wrap.querySelector( '[id]' );
		const caption = (
			wrap.querySelector( 'legend, label' ).firstChild.textContent || ''
		).trim();
		const person = input.closest( '[data-person]' );
		const index = personNodes().indexOf( person );
		const link = document.createElement( 'a' );

		link.href = '#' + target.id;
		// Zkratky jako „PSČ“ zůstávají velkými písmeny.
		link.textContent =
			caption.slice( 0, 2 ) === caption.slice( 0, 2 ).toUpperCase()
				? caption
				: caption.charAt( 0 ).toLowerCase() + caption.slice( 1 );

		if ( index > 0 ) {
			link.textContent += ` (${
				fullName( values( person ) ) || config.messages.person
			})`;
		}

		link.addEventListener( 'click', ( event ) => {
			event.preventDefault();
			target.focus();
		} );

		return link;
	}

	function showAlert( message, links = [] ) {
		const parts = message.split( '%s' );

		alertBox.textContent = parts[ 0 ];

		links.forEach( ( link, index ) => {
			alertBox.append( index > 0 ? ', ' : '', link );
		} );

		alertBox.append( parts[ 1 ] || '' );
		alertBox.hidden = false;
	}

	// Srovná výpis v hlavní hlášce s poli, která jsou ještě chybná. Pořadí je
	// jako na stránce, ne jako v odpovědi.
	function updateAlert() {
		if ( ! isAlertList ) {
			return;
		}

		const links = Array.from( form.querySelectorAll( '[data-wrap]' ) )
			.map( ( wrap ) => wrap.querySelector( '[aria-invalid]' ) )
			.filter( Boolean )
			.map( errorLink );

		if ( links.length ) {
			showAlert(
				links.length === 1
					? config.messages.fixOne
					: config.messages.fixMany,
				links
			);
		} else {
			alertBox.hidden = true;
		}
	}

	function showErrors( errors ) {
		const inputs = Object.keys( errors )
			.map( ( path ) => [ path, findInput( path ) ] )
			.filter( ( [ , input ] ) => input );

		inputs.forEach( ( [ path, input ] ) =>
			showError( input, errors[ path ] )
		);

		if ( errors.form ) {
			showAlert( errors.form );
		} else {
			isAlertList = true;
			updateAlert();
		}

		alertBox.focus();
	}

	function setBusy( isBusy ) {
		submits.forEach( ( button ) => {
			button.disabled = isBusy;
			button.textContent = isBusy ? config.messages.sending : submitLabel;
		} );
	}

	function fail( message ) {
		showAlert( message || config.messages.failed );
		alertBox.focus();
		setBusy( false );
	}

	function send( event ) {
		event.preventDefault();

		if ( submits[ 0 ].disabled ) {
			return;
		}

		clearErrors();
		setBusy( true );

		const extra = values( root );

		fetch( config.url, {
			method: 'POST',
			headers: { 'Content-Type': 'application/json' },
			body: JSON.stringify( {
				persons: personNodes().map( values ),
				guardian: extra.guardian,
				website: extra.website,
			} ),
		} )
			.then( ( response ) => response.json() )
			.then( ( data ) => {
				if ( data.redirect ) {
					// Tlačítka zůstávají zamčená, ať druhé klepnutí nezaloží druhou přihlášku.
					window.location.assign( data.redirect );
				} else if ( data.errors ) {
					showErrors( data.errors );
					setBusy( false );
				} else {
					fail( data.message );
				}
			} )
			.catch( () => fail() );
	}

	// Našeptávač adres z RÚIAN. Jen pro Česko, jinde registr adresy nezná.
	// Vlastní seznam, ne <datalist>: ten některé prohlížeče vyplní prvním
	// návrhem i při pouhém odchodu z pole Tabem. Tady návrh vybere jen klepnutí,
	// nebo šipky a Enter (vzor combobox z WAI-ARIA).
	let timer = 0;
	let request = null;

	// „Hlavní 12, Dolní Lhota“: registr najde adresu podle ulice, čísla a obce
	// (nebo PSČ), samotná ulice nabídne náhodné obce.
	function addressQuery( person ) {
		const data = values( person );
		const number = [ data.house_number, data.orientation_number ]
			.filter( Boolean )
			.join( '/' );
		const place = data.city || data.postcode;

		return (
			[ data.street, number ].filter( Boolean ).join( ' ' ) +
			( place ? ', ' + place : '' )
		);
	}

	function addressList( person ) {
		return person.querySelector( '[data-address-list]' );
	}

	function closeSuggestions( person ) {
		const list = addressList( person );

		list.hidden = true;
		list.textContent = '';
		person
			.querySelectorAll( '[aria-controls="' + list.id + '"]' )
			.forEach( ( input ) => {
				input.setAttribute( 'aria-expanded', 'false' );
				input.removeAttribute( 'aria-activedescendant' );
			} );
	}

	function showSuggestions( input, texts ) {
		const person = input.closest( '[data-person]' );

		closeSuggestions( person );

		// Odpověď mohla dorazit, až člověk z pole odešel.
		if ( ! texts.length || input.ownerDocument.activeElement !== input ) {
			return;
		}

		const list = addressList( person );

		texts.forEach( ( text, index ) => {
			const option = document.createElement( 'li' );

			option.id = `${ list.id }-${ index }`;
			option.setAttribute( 'role', 'option' );
			option.setAttribute( 'aria-selected', 'false' );
			option.textContent = text;
			list.appendChild( option );
		} );

		// Pod řádek s polem, přes celou šířku adresy.
		list.style.top = `${ input.offsetTop + input.offsetHeight + 4 }px`;
		list.hidden = false;
		input.setAttribute( 'aria-expanded', 'true' );
	}

	function chooseSuggestion( input, option ) {
		const person = input.closest( '[data-person]' );
		const address = readAddress( option.textContent );

		closeSuggestions( person );

		if ( address ) {
			Object.keys( address ).forEach( ( name ) => {
				const target = field( person, name );

				target.value = address[ name ];

				if ( target.value ) {
					clearError( target );
				}
			} );
			refresh();
		}
	}

	function moveSuggestion( input, step ) {
		const list = addressList( input.closest( '[data-person]' ) );
		const options = Array.from( list.children );
		const current = options.findIndex(
			( option ) => option.getAttribute( 'aria-selected' ) === 'true'
		);
		const next = ( current + step + options.length ) % options.length;

		options.forEach( ( option, index ) =>
			option.setAttribute( 'aria-selected', String( index === next ) )
		);
		input.setAttribute( 'aria-activedescendant', options[ next ].id );
		options[ next ].scrollIntoView( { block: 'nearest' } );
	}

	function suggestionKeys( event ) {
		const input = event.target;

		if (
			! ADDRESS_INPUTS.includes( input.dataset.field ) ||
			input.getAttribute( 'aria-expanded' ) !== 'true'
		) {
			return;
		}

		const active = input.getAttribute( 'aria-activedescendant' );

		if ( event.key === 'ArrowDown' || event.key === 'ArrowUp' ) {
			event.preventDefault();
			moveSuggestion( input, event.key === 'ArrowDown' ? 1 : -1 );
		} else if ( event.key === 'Enter' && active ) {
			// Enter s vybraným návrhem nesmí odeslat formulář.
			event.preventDefault();
			chooseSuggestion( input, document.getElementById( active ) );
		} else if ( event.key === 'Escape' ) {
			closeSuggestions( input.closest( '[data-person]' ) );
		}
	}

	function suggest( input ) {
		const person = input.closest( '[data-person]' );

		window.clearTimeout( timer );
		closeSuggestions( person );

		if (
			field( person, 'country' ).value !== 'CZ' ||
			field( person, 'street' ).value.trim().length < ADDRESS_MIN_LENGTH
		) {
			return;
		}

		timer = window.setTimeout( () => {
			if ( request ) {
				request.abort();
			}

			request = new window.AbortController();

			const url = new URL( config.addressUrl );

			url.search = new URLSearchParams( {
				text: addressQuery( person ),
				maxSuggestions: '8',
				f: 'json',
			} );

			fetch( url, { signal: request.signal } )
				.then( ( response ) => response.json() )
				.then( ( data ) =>
					showSuggestions(
						input,
						( data.suggestions || [] ).map( ( item ) => item.text )
					)
				)
				// Bez našeptávače se adresa vyplní ručně, formulář funguje dál.
				.catch( () => {} );
		}, ADDRESS_DELAY );
	}

	persons.addEventListener( 'keydown', suggestionKeys );

	// Odchod z pole (i Tabem) seznam zavře a nic nevybere.
	persons.addEventListener( 'focusout', ( event ) => {
		if ( ADDRESS_INPUTS.includes( event.target.dataset.field ) ) {
			window.clearTimeout( timer );
			closeSuggestions( event.target.closest( '[data-person]' ) );
		}
	} );

	// Překlep v rodném čísle se ukáže hned po odchodu z pole. Prázdné pole hlásí
	// až odeslání. Hláška odsune, co je pod ní, a proto čeká, až doběhne
	// klepnutí, kterým člověk pole opustil — jinak by se minulo cílem.
	persons.addEventListener( 'focusout', ( { target } ) => {
		if ( target.dataset.field !== 'birth_number' ) {
			return;
		}

		window.setTimeout( () => {
			if (
				! target.matches( ':focus' ) &&
				target.value.trim() &&
				! readBirthNumber( target.value )
			) {
				showError( target, config.messages.birthNumber );
			}
		}, BIRTH_NUMBER_DELAY );
	} );

	// Klepnutí do seznamu nesmí pole opustit, jinak by se seznam zavřel dřív,
	// než se návrh vybere.
	persons.addEventListener( 'mousedown', ( event ) => {
		if ( event.target.closest( '[data-address-list]' ) ) {
			event.preventDefault();
		}
	} );

	persons.addEventListener( 'click', ( event ) => {
		const option = event.target.closest(
			'[data-address-list] [role="option"]'
		);

		if ( option ) {
			const list = option.closest( '[data-address-list]' );

			chooseSuggestion(
				list
					.closest( '[data-person]' )
					.querySelector(
						`[aria-controls="${ list.id }"][aria-expanded="true"]`
					),
				option
			);
		}
	} );

	addButton.addEventListener( 'click', () => {
		const holder = document.createElement( 'div' );

		holder.innerHTML = template.innerHTML.replace(
			/__i__/g,
			String( nextIndex )
		);
		nextIndex++;

		const person = holder.querySelector( '[data-person]' );

		persons.appendChild( person );
		refresh();
		field( person, 'first_name' ).focus();
	} );

	persons.addEventListener( 'click', ( event ) => {
		if ( event.target.closest( '[data-remove-person]' ) ) {
			event.target.closest( '[data-person]' ).remove();
			refresh();
			updateAlert();
			addButton.focus();
		}
	} );

	// Před přepočtem: ten by jinak volbu hned vrátil podle rodného čísla.
	form.addEventListener( 'input', ( event ) => {
		if ( event.target.dataset.field === 'sex' ) {
			event.target.closest( '[data-person]' ).dataset.sexChosen = '1';
		}

		if ( ADDRESS_INPUTS.includes( event.target.dataset.field ) ) {
			suggest( event.target );
		}
	} );
	form.addEventListener( 'input', refresh );
	form.addEventListener( 'input', ( { target } ) => clearError( target ) );
	form.addEventListener( 'change', refresh );
	form.addEventListener( 'change', ( { target } ) => clearError( target ) );
	form.addEventListener( 'submit', send );

	// Návrat tlačítkem Zpět z platební stránky: prohlížeč vrátí stránku
	// i se zamčenými tlačítky.
	window.addEventListener( 'pageshow', () => setBusy( false ) );

	pending.dataset.text = pending.textContent;
	refresh();
}

document.querySelectorAll( '[data-kct-membership]' ).forEach( setup );
