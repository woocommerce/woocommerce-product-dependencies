/**
 * Internal dependencies
 */
const { test, expect } = require( '../fixtures/storefront' );

// WordPress renders the quotes around product names as straight or curly quotes.
const purchaseError =
	/.Members Event. is only available in combination with .Membership.\. To purchase this product, please add .Membership. to your cart\./;
const ownershipError =
	/Access to .Alumni Event. is restricted to customers who have previously purchased .Membership.\./;
const categoryError =
	/.Course Workshop. requires purchasing a product from the .Courses. category\. If you have previously purchased a product from the .Courses. category, please log in to verify ownership and try again\./;

test( 'a customer without the required product is refused and sees why', async ( {
	storefront: store,
} ) => {
	await store.addFromProductPage( 'members-event' );
	await store.expectError( purchaseError );
	await store.expectCart( [] );

	await store.addFromShop( 'Members Event' );
	await store.expectError( purchaseError );
	await store.expectCart( [] );
} );

test( 'a customer with the required product in the cart can check out', async ( {
	storefront: store,
} ) => {
	await store.addFromShop( 'Membership' );
	await store.expectCart( [ 'Membership' ] );
	await store.addFromProductPage( 'members-event' );
	await store.expectCart( [ 'Membership', 'Members Event' ] );

	await store.openCheckout();
	await store.fillCheckout();
	await store.submitOrder();
	await store.expectOrderReceived();
} );

test( 'a customer who bought the required product before can check out', async ( {
	storefront: store,
} ) => {
	const email = await store.register();
	await store.addFromProductPage( 'alumni-event' );
	await store.expectError( ownershipError );
	await store.expectCart( [] );

	await store.addFromProductPage( 'membership' );
	await store.expectCart( [ 'Membership' ] );
	await store.openCheckout();
	await store.fillCheckout( email );
	await store.submitOrder();
	await store.expectOrderReceived();
	await store.expectCart( [] );

	await store.addFromProductPage( 'alumni-event' );
	await store.expectCart( [ 'Alumni Event' ] );
	await store.openCheckout();
	await store.fillCheckout( email );
	await store.submitOrder();
	await store.expectOrderReceived();
} );

test( 'a product from the required category unlocks checkout', async ( {
	storefront: store,
} ) => {
	await store.addFromProductPage( 'course-workshop' );
	await store.expectError( categoryError );
	await store.expectCart( [] );

	await store.addFromProductPage( 'beginner-course' );
	await store.expectCart( [ 'Beginner Course' ] );
	await store.addFromProductPage( 'course-workshop' );
	await store.expectCart( [ 'Beginner Course', 'Course Workshop' ] );

	await store.openCheckout();
	await store.fillCheckout();
	await store.removeInAnotherTab( 'Beginner Course' );
	await store.expectOrderRefused( categoryError );
	await store.expectCart( [ 'Course Workshop' ] );

	await store.addFromProductPage( 'beginner-course' );
	await store.openCheckout();
	await store.fillCheckout();
	await store.submitOrder();
	await store.expectOrderReceived();
} );

test( 'removing the required product from the cart blocks checkout', async ( {
	page,
	storefront: store,
} ) => {
	await store.addFromProductPage( 'membership' );
	await store.expectCart( [ 'Membership' ] );
	await store.addFromProductPage( 'members-event' );
	await store.expectCart( [ 'Membership', 'Members Event' ] );

	await store.removeFromCartPage( 'Membership' );
	await store.expectError( purchaseError );
	await store.expectCart( [ 'Members Event' ] );

	await store.openCheckout();
	if ( store.blocks ) {
		// The Checkout block shows the error and keeps the form.
		await store.expectError( purchaseError );
		await store.fillCheckout();
		await store.expectOrderRefused( purchaseError );
	} else {
		await expect(
			page.getByText(
				'There are some issues with the items in your cart.'
			)
		).toBeVisible();
		await expect( store.placeOrder ).toHaveCount( 0 );
	}
} );

test( 'an open checkout is refused once the required product is gone', async ( {
	storefront: store,
} ) => {
	await store.addFromProductPage( 'membership' );
	await store.expectCart( [ 'Membership' ] );
	await store.addFromProductPage( 'members-event' );
	await store.expectCart( [ 'Membership', 'Members Event' ] );
	await store.openCheckout();
	await store.fillCheckout();

	await store.removeInAnotherTab( 'Membership' );
	await store.expectOrderRefused( purchaseError );
	await store.expectCart( [ 'Members Event' ] );
} );
