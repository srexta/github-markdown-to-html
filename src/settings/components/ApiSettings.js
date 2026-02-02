import { TextControl } from '@wordpress/components';

export default function ApiSettings( { settings, hasToken, onChange } ) {
	return (
		<>
			<TextControl
				label="GitHub Personal Access Token"
				help={
					hasToken
						? 'A token is currently saved. Enter a new value to replace it, or leave blank to keep the existing token.'
						: 'Enter a token to increase the API rate limit from 60 to 5,000 requests per hour. No special scopes needed for public repos.'
				}
				type="password"
				value={ settings.github_token }
				onChange={ ( value ) => onChange( 'github_token', value ) }
				placeholder={ hasToken ? '••••••••' : 'ghp_...' }
				autoComplete="off"
			/>
			<TextControl
				label="Cache Duration (seconds)"
				help="How long to cache fetched content. Minimum 60 seconds."
				type="number"
				value={ String( settings.cache_ttl ) }
				onChange={ ( value ) =>
					onChange( 'cache_ttl', parseInt( value, 10 ) || 3600 )
				}
				min={ 60 }
				step={ 60 }
			/>
		</>
	);
}
