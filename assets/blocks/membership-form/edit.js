import { __ } from '@wordpress/i18n';
import { useBlockProps } from '@wordpress/block-editor';
import { Disabled } from '@wordpress/components';
import ServerSideRender from '@wordpress/server-side-render';

export default function Edit( { name } ) {
	return (
		<div { ...useBlockProps() }>
			<p>
				{ __(
					'Ceník, rok a příjem přihlášek se nastavují v KČT → Nastavení → Členství.',
					'kct'
				) }
			</p>
			<Disabled>
				<ServerSideRender block={ name } />
			</Disabled>
		</div>
	);
}
