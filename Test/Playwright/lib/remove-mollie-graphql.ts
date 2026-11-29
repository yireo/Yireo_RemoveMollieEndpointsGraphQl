import {test, expect, Page} from '@playwright/test';

export const HYVA_THEME = 'Hyva/default-csp';
export const LUMA_THEME = 'Magento/luma';

export type GraphQlResult = {data?: any, errors?: Array<{message: string}>};

const token = () => process.env.TEST_TOKEN;

/**
 * The Loki_FunctionalTests configure endpoint resets the theme to Magento/luma when `theme` is missing,
 * so the theme is passed with every call.
 */
export async function configureTheme(page: Page, theme: string) {
    const response = await page.request.post('/loki_functional_tests/index/configure?token=' + token(), {
        form: {config: JSON.stringify({theme})},
    });

    const body = await response.text();
    let data: any;
    try {
        data = JSON.parse(body);
    } catch (error) {
        throw new Error(`Configure endpoint returned no JSON (status ${response.status()}): ${body.slice(0, 500)}`);
    }

    if (data.error) {
        throw new Error('Configure error: ' + data.error);
    }

    const themeErrors: string[] = data.result?.theme?.errors ?? [];
    test.skip(themeErrors.some(error => error.includes('not found')), `Theme "${theme}" is not installed`);
    expect(themeErrors, 'Configure theme errors').toEqual([]);
}

export async function openHomepage(page: Page) {
    const response = await page.goto('/?remove_mollie_graphql=' + Date.now());
    expect(response, 'Response of homepage').not.toBeNull();
    expect(response!.status()).toBe(200);
}

/**
 * Send a GraphQL request from within the browser, like the storefront JavaScript does
 */
export async function graphQl(page: Page, query: string, variables: Record<string, unknown> = {}): Promise<GraphQlResult> {
    return page.evaluate(async ({query, variables}) => {
        const response = await fetch('/graphql', {
            method: 'POST',
            headers: {'Content-Type': 'application/json', 'Accept': 'application/json'},
            body: JSON.stringify({query, variables}),
        });

        return response.json();
    }, {query, variables});
}

export function getErrorMessages(result: GraphQlResult): string[] {
    return (result.errors ?? []).map(error => error.message);
}

export function cannotQueryField(fieldName: string, typeName: string): string {
    return `Cannot query field "${fieldName}" on type "${typeName}".`;
}

export function isMollieName(name: string): boolean {
    return /^mollie/i.test(name);
}

export {test, expect};
