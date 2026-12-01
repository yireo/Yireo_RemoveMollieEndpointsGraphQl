import {
    test,
    expect,
    configureTheme,
    openHomepage,
    graphQl,
    getErrorMessages,
    cannotQueryField,
    isMollieName,
} from './remove-mollie-graphql';

/**
 * Shared test cases for Luma and Hyva, sending GraphQL requests from the storefront in the browser
 */
export function defineRemoveMollieGraphQlTests(theme: string) {
    test.beforeEach(async function ({page}) {
        await configureTheme(page, theme);
    });

    test('the homepage loads without GraphQL errors', async function ({page}) {
        const graphQlErrors: string[] = [];
        page.on('response', async response => {
            if (!new URL(response.url()).pathname.startsWith('/graphql')) {
                return;
            }

            const body = await response.json().catch(() => ({}));
            graphQlErrors.push(...(body.errors ?? []).map((error: {message: string}) => error.message));
        });

        await openHomepage(page);
        await page.waitForLoadState('networkidle');
        expect(graphQlErrors).toEqual([]);
    });

    test('a regular GraphQL query still works', async function ({page}) {
        await openHomepage(page);
        const result = await graphQl(page, '{ storeConfig { store_code } }');

        expect(getErrorMessages(result)).toEqual([]);
        expect(result.data.storeConfig.store_code).toBe('default');
    });

    const mollieQueries = [
        {query: '{ storeConfig { mollie { live_mode } } }', field: 'mollie', type: 'StoreConfig'},
        {query: '{ molliePaymentMethods { methods { code } } }', field: 'molliePaymentMethods', type: 'Query'},
        {query: '{ mollieCustomerOrder(hash: "foo") { id } }', field: 'mollieCustomerOrder', type: 'Query'},
        {
            query: 'mutation { createMollieTransaction(input: {payment_token: "foo"}) { checkout_url } }',
            field: 'createMollieTransaction',
            type: 'Mutation',
        },
        {
            query: 'mutation { mollieRestoreCart(input: {cart_id: "foo"}) { cart { id } } }',
            field: 'mollieRestoreCart',
            type: 'Mutation',
        },
        {
            query: 'mutation { mollieProcessTransaction(input: {payment_token: "foo"}) { paymentStatus } }',
            field: 'mollieProcessTransaction',
            type: 'Mutation',
        },
    ];

    for (const {query, field, type} of mollieQueries) {
        test(`the Mollie field ${type}.${field} is rejected`, async function ({page}) {
            await openHomepage(page);
            const result = await graphQl(page, query);

            expect(result.data ?? null).toBeNull();
            expect(getErrorMessages(result)).toContain(cannotQueryField(field, type));
        });
    }

    test('a guest cart has payment methods but no Mollie meta', async function ({page}) {
        await openHomepage(page);
        const cartResult = await graphQl(page, 'mutation { createEmptyCart }');
        expect(getErrorMessages(cartResult)).toEqual([]);
        const cartId = cartResult.data.createEmptyCart;
        expect(cartId).toBeTruthy();

        const paymentMethodsQuery = 'query ($cartId: String!) { cart(cart_id: $cartId) { available_payment_methods { code } } }';
        const paymentMethodsResult = await graphQl(page, paymentMethodsQuery, {cartId});
        expect(getErrorMessages(paymentMethodsResult)).toEqual([]);
        expect(Array.isArray(paymentMethodsResult.data.cart.available_payment_methods)).toBeTruthy();

        const mollieMetaQuery = 'query ($cartId: String!) { cart(cart_id: $cartId) { available_payment_methods { mollie_meta { image } } } }';
        const mollieMetaResult = await graphQl(page, mollieMetaQuery, {cartId});
        expect(getErrorMessages(mollieMetaResult)).toContain(cannotQueryField('mollie_meta', 'AvailablePaymentMethod'));
    });

    const extendedTypes = [
        'Query',
        'Mutation',
        'Cart',
        'CartPrices',
        'AvailablePaymentMethod',
        'SelectedPaymentMethod',
        'StoreConfig',
        'Order',
        'PaymentMethodInput',
        'PlaceOrderInput',
    ];

    for (const typeName of extendedTypes) {
        test(`introspection of ${typeName} shows no Mollie fields`, async function ({page}) {
            await openHomepage(page);
            const query = 'query ($name: String!) { __type(name: $name) { name fields { name } inputFields { name } } }';
            const result = await graphQl(page, query, {name: typeName});
            expect(getErrorMessages(result)).toEqual([]);

            const type = result.data.__type;
            test.skip(type === null, `Type "${typeName}" is not part of the schema`);

            const fieldNames = [...(type.fields ?? []), ...(type.inputFields ?? [])].map(field => field.name);
            expect(fieldNames.length).toBeGreaterThan(0);
            expect(fieldNames.filter(isMollieName)).toEqual([]);
        });
    }

    test('introspection shows no Mollie types', async function ({page}) {
        await openHomepage(page);
        const result = await graphQl(page, '{ __schema { types { name } } }');
        expect(getErrorMessages(result)).toEqual([]);

        const typeNames: string[] = result.data.__schema.types.map((type: {name: string}) => type.name);
        expect(typeNames).toContain('StoreConfig');
        expect(typeNames.filter(isMollieName)).toEqual([]);

        const unknownTypeResult = await graphQl(page, '{ __type(name: "YireoNonExistingGraphQlType") { name } }');
        const mollieTypeResult = await graphQl(page, '{ __type(name: "MollieStoreConfig") { name } }');
        expect(getErrorMessages(mollieTypeResult)).toEqual(getErrorMessages(unknownTypeResult));
        expect(mollieTypeResult.data?.__type ?? null).toBeNull();
    });
}
