import { createRoot } from '@wordpress/element';
import SettingsPage from './SettingsPage';

document.addEventListener( 'DOMContentLoaded', () => {
	const rootEl = document.getElementById( 'ghmd-settings-root' );
	if ( rootEl ) {
		const root = createRoot( rootEl );
		root.render( <SettingsPage /> );
	}
} );
