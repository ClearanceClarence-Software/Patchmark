import { Component } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import type { ReactNode } from 'react';

interface Props {
	// What failed, in a few words: "this file", "this tab".
	what: string;
	// Changing this clears the error, so picking another file or tab starts fresh.
	resetKey?: string;
	children: ReactNode;
}

interface State {
	error: Error | null;
	key?: string;
}

/**
 * Keeps one part that fails to draw (an unusual file in the diff, say) from taking the whole
 * review down with it. The rest of the page stays usable and the error is shown in place.
 */
export default class ErrorBoundary extends Component< Props, State > {
	state: State = { error: null, key: this.props.resetKey };

	static getDerivedStateFromError( error: Error ): Partial< State > {
		return { error };
	}

	static getDerivedStateFromProps(
		props: Props,
		state: State
	): Partial< State > | null {
		return props.resetKey !== state.key
			? { error: null, key: props.resetKey }
			: null;
	}

	componentDidCatch( error: Error ) {
		// eslint-disable-next-line no-console
		console.error( 'Patchmark:', error );
	}

	render() {
		const { error } = this.state;
		if ( ! error ) {
			return this.props.children;
		}
		return (
			<div className="pmk-callout is-warn pmk-crash" role="alert">
				<strong>{ this.props.what }</strong>
				<p>
					{ __(
						'The rest of the review still works. If this keeps happening, please report it with the message below.',
						'patchmark'
					) }
				</p>
				<code>{ String( error.message || error ) }</code>
			</div>
		);
	}
}
