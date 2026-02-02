import { useState } from '@wordpress/element';
import { Button, Notice } from '@wordpress/components';
import apiFetch from '@wordpress/api-fetch';

export default function SyncButton() {
	const [ syncing, setSyncing ] = useState( false );
	const [ result, setResult ] = useState( null );

	const handleSync = () => {
		setSyncing( true );
		setResult( null );

		apiFetch( {
			path: '/ghmd/v1/sync',
			method: 'POST',
		} )
			.then( ( data ) => {
				setResult( {
					status: 'success',
					message: data.message || 'Cache cleared successfully.',
				} );
				setSyncing( false );
			} )
			.catch( ( err ) => {
				setResult( {
					status: 'error',
					message: err.message || 'Failed to clear cache.',
				} );
				setSyncing( false );
			} );
	};

	return (
		<div>
			<Button
				variant="secondary"
				onClick={ handleSync }
				isBusy={ syncing }
				disabled={ syncing }
			>
				{ syncing ? 'Syncing...' : 'Sync Now \u2014 Clear All Cached Content' }
			</Button>

			{ result && (
				<Notice
					status={ result.status }
					isDismissible
					onDismiss={ () => setResult( null ) }
					style={ { marginTop: '12px' } }
				>
					{ result.message }
				</Notice>
			) }
		</div>
	);
}
