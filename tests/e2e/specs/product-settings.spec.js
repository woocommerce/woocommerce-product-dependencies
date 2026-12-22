/**
 * Internal dependencies
 */
const { test, expect } = require( '../fixtures/storefront' );

// The product editor is the same in both checkout modes.
test(
	'a merchant adds a dependency to a product and saves it',
	{ tag: '@legacy-only' },
	async ( { browser, baseURL, page, storefront: store } ) => {
		const notice = 'Join our club first.';
		const title = `Workshop ${ Date.now() }`;

		await store.visit( '/wp-login.php' );
		await page.locator( '#user_login' ).fill( 'admin' );
		await page.locator( '#user_pass' ).fill( 'password' );
		await page.locator( '#wp-submit' ).click();
		await expect( page.locator( '#wpadminbar' ) ).toBeVisible();

		await store.visit( '/wp-admin/post-new.php?post_type=product' );
		await page.locator( '#title' ).fill( title );
		await page.locator( '#_regular_price' ).fill( '10' );

		const openTab = () =>
			page.locator( '.product_data_tabs .dependencies_tab a' ).click();
		// The dropdown closes when the page takes the focus while it loads, so search again.
		const choose = ( field, name ) =>
			expect( async () => {
				const search = field.locator( '.select2-search__field' );
				await search.fill( '' );
				await search.fill( name );
				await page
					.locator( '.select2-results__option' )
					.filter( { hasText: name } )
					.click( { timeout: 3000 } );
			} ).toPass();
		const products = page.locator( '#product_ids_dependencies_choice' );
		const categories = page.locator( '#category_ids_dependencies_choice' );

		await openTab();
		await expect( products ).toBeVisible();
		await expect( categories ).toBeHidden();
		await choose( products, 'Membership' );
		await page.locator( '#dependency_type' ).selectOption( 'Purchase' );
		await page.locator( '#dependency_notice' ).fill( notice );

		const save = async () => {
			await page.locator( '#publish' ).click();
			await expect( page.locator( '#message.updated' ) ).toBeVisible();
			// WooCommerce opens its first tab once the page has loaded.
			await page.waitForLoadState();
			await openTab();
		};
		await save();

		await expect(
			page.locator( '#product_dependencies_dropdown' )
		).toHaveValue( 'product_ids' );
		await expect(
			page.locator( '#tied_products option:checked' )
		).toHaveText( [ /^Membership/ ] );
		await expect( page.locator( '#dependency_type' ) ).toHaveValue( '2' );
		await expect( page.locator( '#dependency_notice' ) ).toHaveValue(
			notice
		);

		// The saved rule applies to customers.
		const url = await page
			.locator( '#sample-permalink a' )
			.getAttribute( 'href' );
		const context = await browser.newContext( { baseURL } );
		const customer = await context.newPage();
		await customer.goto( url );
		await customer.locator( '.single_add_to_cart_button' ).click();
		await expect( customer.locator( '.woocommerce-error' ) ).toContainText(
			notice
		);
		await context.close();

		// Switch the same product to a category rule.
		await page
			.locator( '#product_dependencies_dropdown' )
			.selectOption( 'Select categories' );
		await expect( categories ).toBeVisible();
		await expect( products ).toBeHidden();
		await choose( categories, 'Courses' );
		await save();

		await expect(
			page.locator( '#product_dependencies_dropdown' )
		).toHaveValue( 'category_ids' );
		await expect(
			page.locator( '#tied_categories option:checked' )
		).toHaveText( [ 'Courses' ] );
	}
);
