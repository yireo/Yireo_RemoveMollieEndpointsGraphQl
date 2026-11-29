import {test, LUMA_THEME} from './lib/remove-mollie-graphql';
import {defineRemoveMollieGraphQlTests} from './lib/remove-mollie-graphql-tests';

test.describe('Remove Mollie GraphQL endpoints (Luma)', function () {
    defineRemoveMollieGraphQlTests(LUMA_THEME);
});
