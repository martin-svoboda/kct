/**
 * Blok „Členská přihláška“ — nemá žádné nastavení, všechno se řídí
 * záložkou Členství v KČT → Nastavení.
 */
import { registerBlockType } from '@wordpress/blocks';
import metadata from '../../../blocks/membership-form/block.json';
import Edit from './edit';

registerBlockType( metadata.name, {
	...metadata,
	edit: Edit,
	save: () => null,
} );
