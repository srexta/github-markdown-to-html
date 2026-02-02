import { TextControl } from '@wordpress/components';

export default function RepoSettings( { settings, onChange } ) {
	return (
		<>
			<TextControl
				label="GitHub Repository"
				help="Enter the repository in owner/repo format (e.g., facebook/react)."
				value={ settings.github_repo }
				onChange={ ( value ) => onChange( 'github_repo', value ) }
				placeholder="owner/repo"
			/>
			<TextControl
				label="Path"
				help="Optional subdirectory within the repo to scope the file listing (e.g., docs)."
				value={ settings.github_path }
				onChange={ ( value ) => onChange( 'github_path', value ) }
				placeholder="e.g., docs"
			/>
			<TextControl
				label="Branch"
				help="The branch to fetch files from."
				value={ settings.github_branch }
				onChange={ ( value ) => onChange( 'github_branch', value ) }
				placeholder="main"
			/>
		</>
	);
}
