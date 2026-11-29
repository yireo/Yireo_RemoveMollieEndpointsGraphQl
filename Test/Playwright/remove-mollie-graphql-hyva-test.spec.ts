import {test, HYVA_THEME} from './lib/remove-mollie-graphql';
import {defineRemoveMollieGraphQlTests} from './lib/remove-mollie-graphql-tests';

test.describe('Remove Mollie GraphQL endpoints (Hyva)', function () {
    defineRemoveMollieGraphQlTests(HYVA_THEME);
});
