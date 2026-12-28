/**
 * Tlačítka „Kopírovat“ u platebních údajů na děkovací stránce obchodu
 * i přihlášky, viz Kct\Shop\TransferPayment.
 * Bez schránky (starý prohlížeč, stránka bez https) zůstanou skrytá.
 */
const status = document.querySelector( '[data-copy-status]' );

if ( window.navigator.clipboard && status ) {
	document.querySelectorAll( '[data-copy]' ).forEach( ( button ) => {
		button.hidden = false;
		button.addEventListener( 'click', () => {
			window.navigator.clipboard
				.writeText( button.dataset.copy )
				.then( () => {
					// Stejný text by odečítač podruhé nepřečetl.
					status.textContent = '';
					window.setTimeout( () => {
						status.textContent = status.dataset.text;
					}, 100 );
				} )
				// Bez oprávnění ke schránce zbývá údaj přepsat.
				.catch( () => {} );
		} );
	} );
}
