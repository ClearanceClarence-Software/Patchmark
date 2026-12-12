import { createRoot, flushSync } from '@wordpress/element';
import ErrorBoundary from '../../app/components/ErrorBoundary';

function Broken( { fail }: { fail: boolean } ) {
	if ( fail ) {
		throw new Error( 'boom' );
	}
	return <p>fine</p>;
}

describe( 'ErrorBoundary', () => {
	it( 'shows the error in place and recovers when the reset key changes', () => {
		const host = document.createElement( 'div' );
		const root = createRoot( host );
		const draw = ( fail: boolean, key: string ) =>
			flushSync( () =>
				root.render(
					<div>
						<p>outside</p>
						<ErrorBoundary
							what="This file could not be shown."
							resetKey={ key }
						>
							<Broken fail={ fail } />
						</ErrorBoundary>
					</div>
				)
			);

		draw( true, 'a.php' );
		expect( console ).toHaveErrored();
		expect( host.textContent ).toContain( 'outside' );
		expect( host.textContent ).toContain( 'This file could not be shown.' );
		expect( host.textContent ).toContain( 'boom' );

		draw( false, 'b.php' );
		expect( host.textContent ).toContain( 'fine' );
		expect( host.textContent ).not.toContain( 'boom' );
	} );
} );
