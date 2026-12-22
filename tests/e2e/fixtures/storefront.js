/**
 * External dependencies
 */
const { randomUUID } = require( 'node:crypto' );
const { test: base, expect } = require( '@playwright/test' );
const {
	fillBillingCheckoutBlocks,
} = require( '@woocommerce/e2e-utils-playwright' );
const waitForCheckoutUpdates = require( '@woocommerce/extension-tooling/wait-for-checkout-updates' );

const storeApi = '/?rest_route=/wc/store/v1/';

const test = base.extend( {
	storefront: async ( { page }, provide, testInfo ) => {
		const blocks = testInfo.project.name === 'blocks';
		const errors = page.locator(
			blocks
				? '.wc-block-components-notice-banner.is-error'
				: '.woocommerce-error'
		);
		const placeOrder = page.locator(
			blocks
				? '.wc-block-components-checkout-place-order-button'
				: '#place_order'
		);

		async function visit( url ) {
			const response = await page.goto( url );
			expect( response.ok(), `open ${ url }` ).toBe( true );
		}

		async function cart() {
			const response = await page.request.get( storeApi + 'cart' );
			expect( response.ok(), 'read the current Store API cart' ).toBe(
				true
			);
			return {
				...( await response.json() ),
				nonce: response.headers().nonce,
			};
		}

		async function expectCart( names ) {
			await expect
				.poll( async () =>
					( await cart() ).items.map( ( item ) => item.name )
				)
				.toEqual( names );
		}

		await visit(
			blocks ? '/?set_blocks_test_mode=1' : '/?set_legacy_test_mode=1'
		);

		await provide( {
			blocks,
			placeOrder,
			visit,
			expectCart,
			async addFromProductPage( slug ) {
				await visit( `/product/${ slug }/` );
				await page.locator( '.single_add_to_cart_button' ).click();
			},
			async addFromShop( name ) {
				await visit( '/shop/' );
				await page
					.locator( 'li.product' )
					.filter( {
						has: page.getByRole( 'heading', { name, exact: true } ),
					} )
					.locator( '.add_to_cart_button' )
					.click();
			},
			async expectError( text ) {
				await expect(
					errors.filter( { hasText: text } ).first()
				).toBeVisible();
			},
			async removeFromCartPage( name ) {
				await visit( blocks ? '/blocks-cart/' : '/cart/' );
				const row = page
					.locator(
						blocks ? '.wc-block-cart-items__row' : '.cart_item'
					)
					.filter( {
						has: page.getByRole( 'link', { name, exact: true } ),
					} );
				await row
					.locator(
						blocks
							? '.wc-block-cart-item__remove-link'
							: '.product-remove a'
					)
					.click();
				await expect( row ).toHaveCount( 0 );
			},
			// Removes an item the way another browser tab would.
			async removeInAnotherTab( name ) {
				const { items, nonce } = await cart();
				const response = await page.request.post(
					storeApi + 'cart/remove-item',
					{
						headers: { Nonce: nonce },
						data: {
							key: items.find( ( item ) => item.name === name )
								.key,
						},
					}
				);
				expect( response.ok(), `remove ${ name }` ).toBe( true );
			},
			async register() {
				const email = `customer-${ randomUUID() }@example.com`;
				await visit( '/my-account/' );
				await page.locator( '#reg_email' ).fill( email );
				await page
					.getByRole( 'button', { name: 'Register', exact: true } )
					.click();
				await expect(
					page.locator( '.woocommerce-MyAccount-navigation' )
				).toBeVisible();
				return email;
			},
			async openCheckout() {
				await visit( blocks ? '/blocks-checkout/' : '/checkout/' );
			},
			async fillCheckout( email = 'guest@example.com' ) {
				await expect( placeOrder ).toBeVisible();
				if ( blocks ) {
					await page.locator( '#email' ).fill( email );
					await fillBillingCheckoutBlocks( page, {
						country: 'US',
						firstName: 'Jane',
						lastName: 'Doe',
						address: '60 29th Street',
						city: 'San Francisco',
						state: 'CA',
						zip: '94110',
					} );
				} else {
					await page
						.locator( '#billing_country' )
						.selectOption( 'US' );
					await page.locator( '#billing_state' ).selectOption( 'CA' );
					for ( const [ name, value ] of Object.entries( {
						first_name: 'Jane',
						last_name: 'Doe',
						address_1: '60 29th Street',
						city: 'San Francisco',
						postcode: '94110',
						phone: '123456789',
						email,
					} ) ) {
						await page
							.locator( `#billing_${ name }` )
							.fill( value );
					}
					await page.locator( '#billing_email' ).blur();
				}
				await page.getByLabel( 'Dummy Payment' ).check();
				await waitForCheckoutUpdates( page );
			},
			async submitOrder() {
				await placeOrder.click();
			},
			async expectOrderRefused( text ) {
				const [ result ] = await Promise.all( [
					page.waitForResponse(
						( response ) =>
							response.request().method() === 'POST' &&
							( blocks
								? decodeURIComponent( response.url() ).includes(
										'/wc/store/v1/checkout'
									)
								: response
										.url()
										.includes( 'wc-ajax=checkout' ) )
					),
					placeOrder.click(),
				] );
				if ( blocks ) {
					expect( result.ok() ).toBe( false );
				} else {
					expect( ( await result.json() ).result ).toBe( 'failure' );
				}
				await expect(
					errors.filter( { hasText: text } ).first()
				).toBeVisible();
				await expect( page ).not.toHaveURL( /order-received/ );
			},
			async expectOrderReceived() {
				await expect( page ).toHaveURL( /\/order-received\// );
				await expect(
					page.getByText( 'Thank you. Your order has been received.' )
				).toBeVisible();
			},
		} );
	},
} );

module.exports = { test, expect };
