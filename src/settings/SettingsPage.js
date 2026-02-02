import { useState, useEffect } from '@wordpress/element';
import {
	Button,
	Card,
	CardBody,
	CardHeader,
	Notice,
	Spinner,
} from '@wordpress/components';
import apiFetch from '@wordpress/api-fetch';
import RepoSettings from './components/RepoSettings';
import ApiSettings from './components/ApiSettings';
import SyncButton from './components/SyncButton';

export default function SettingsPage() {
	const [ settings, setSettings ] = useState( {
		github_repo: '',
		github_path: '',
		github_branch: 'main',
		github_token: '',
		cache_ttl: 3600,
	} );
	const [ hasToken, setHasToken ] = useState( false );
	const [ loading, setLoading ] = useState( true );
	const [ saving, setSaving ] = useState( false );
	const [ notice, setNotice ] = useState( null );

	useEffect( () => {
		apiFetch( { path: '/ghmd/v1/settings' } )
			.then( ( data ) => {
				setHasToken( data.has_token || false );
				setSettings( {
					github_repo: data.github_repo || '',
					github_path: data.github_path || '',
					github_branch: data.github_branch || 'main',
					github_token: '',
					cache_ttl: data.cache_ttl || 3600,
				} );
				setLoading( false );
			} )
			.catch( () => {
				setNotice( {
					status: 'error',
					message: 'Failed to load settings.',
				} );
				setLoading( false );
			} );
	}, [] );

	const updateSetting = ( key, value ) => {
		setSettings( ( prev ) => ( { ...prev, [ key ]: value } ) );
	};

	const handleSave = () => {
		setSaving( true );
		setNotice( null );

		apiFetch( {
			path: '/ghmd/v1/settings',
			method: 'POST',
			data: settings,
		} )
			.then( () => {
				setNotice( {
					status: 'success',
					message: 'Settings saved successfully.',
				} );
				if ( settings.github_token ) {
					setHasToken( true );
					setSettings( ( prev ) => ( {
						...prev,
						github_token: '',
					} ) );
				}
				setSaving( false );
			} )
			.catch( ( err ) => {
				setNotice( {
					status: 'error',
					message:
						err.message || 'Failed to save settings.',
				} );
				setSaving( false );
			} );
	};

	if ( loading ) {
		return (
			<div style={ { padding: '40px', textAlign: 'center' } }>
				<Spinner />
			</div>
		);
	}

	return (
		<div style={ { maxWidth: '720px' } }>
			{ notice && (
				<Notice
					status={ notice.status }
					isDismissible
					onDismiss={ () => setNotice( null ) }
					style={ { marginBottom: '16px' } }
				>
					{ notice.message }
				</Notice>
			) }

			<Card style={ { marginBottom: '16px' } }>
				<CardHeader>
					<h2 style={ { margin: 0 } }>Repository Configuration</h2>
				</CardHeader>
				<CardBody>
					<RepoSettings
						settings={ settings }
						onChange={ updateSetting }
					/>
				</CardBody>
			</Card>

			<Card style={ { marginBottom: '16px' } }>
				<CardHeader>
					<h2 style={ { margin: 0 } }>Advanced Settings</h2>
				</CardHeader>
				<CardBody>
					<ApiSettings
						settings={ settings }
						hasToken={ hasToken }
						onChange={ updateSetting }
					/>
				</CardBody>
			</Card>

			<div
				style={ {
					display: 'flex',
					gap: '12px',
					alignItems: 'center',
					marginBottom: '24px',
				} }
			>
				<Button
					variant="primary"
					onClick={ handleSave }
					isBusy={ saving }
					disabled={ saving }
				>
					{ saving ? 'Saving...' : 'Save Settings' }
				</Button>
			</div>

			<Card>
				<CardHeader>
					<h2 style={ { margin: 0 } }>Cache Management</h2>
				</CardHeader>
				<CardBody>
					<p style={ { marginTop: 0 } }>
						Clear all cached GitHub content. The next time a page
						with the shortcode is loaded, fresh content will be
						fetched from GitHub.
					</p>
					<SyncButton />
				</CardBody>
			</Card>

			<Card style={ { marginTop: '16px' } }>
				<CardHeader>
					<h2 style={ { margin: 0 } }>Usage</h2>
				</CardHeader>
				<CardBody>
					<p>
						Add the following shortcode to any post or page. When{' '}
						<code>repo</code> is omitted, it uses the repository
						configured above.
					</p>
					<pre
						style={ {
							background: '#f0f0f0',
							padding: '12px',
							borderRadius: '4px',
						} }
					>
						<code>[github_docs]</code>
					</pre>
					<p>You can also override per-shortcode:</p>
					<pre
						style={ {
							background: '#f0f0f0',
							padding: '12px',
							borderRadius: '4px',
						} }
					>
						<code>
							[github_docs repo="owner/repo" path="docs"
							branch="main"]
						</code>
					</pre>
				</CardBody>
			</Card>
		</div>
	);
}
