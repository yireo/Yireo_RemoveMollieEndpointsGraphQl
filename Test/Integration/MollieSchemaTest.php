<?php

declare(strict_types=1);

namespace Yireo\RemoveMollieEndpointsGraphQl\Test\Integration;

use GraphQL\Type\Definition\InputObjectType;
use GraphQL\Type\Definition\InterfaceType;
use GraphQL\Type\Definition\ObjectType;
use GraphQL\Type\Schema;
use Magento\Framework\GraphQl\Schema\SchemaGeneratorInterface;
use Magento\Framework\Module\ModuleList;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * @magentoAppArea graphql
 */
class MollieSchemaTest extends TestCase
{
    protected function setUp(): void
    {
        if (false === Bootstrap::getObjectManager()->create(ModuleList::class)->has('Mollie_Payment')) {
            $this->markTestSkipped('Module Mollie_Payment is not enabled');
        }
    }

    #[DataProvider('getMollieFields')]
    public function testMollieFieldIsRemoved(string $typeName, string $fieldName): void
    {
        $type = $this->getSchema()->getType($typeName);
        if ($type === null) {
            $this->markTestSkipped('Type "' . $typeName . '" is not part of the schema');
        }

        $this->assertTrue(
            $type instanceof ObjectType || $type instanceof InterfaceType || $type instanceof InputObjectType
        );
        $this->assertNotContains($fieldName, array_keys($type->getFields()), $typeName . '.' . $fieldName);
    }

    public static function getMollieFields(): array
    {
        return [
            ['Query', 'molliePaymentMethods'],
            ['Query', 'mollieCustomerOrder'],
            ['Mutation', 'createMollieTransaction'],
            ['Mutation', 'mollieRestoreCart'],
            ['Mutation', 'mollieProcessTransaction'],
            ['Mutation', 'mollieApplePayValidation'],
            ['Mutation', 'molliePaymentLinkRedirect'],
            ['StoreConfig', 'mollie'],
            ['Cart', 'mollie_available_issuers'],
            ['CartPrices', 'mollie_payment_fee'],
            ['AvailablePaymentMethod', 'mollie_available_issuers'],
            ['AvailablePaymentMethod', 'mollie_available_terminals'],
            ['AvailablePaymentMethod', 'mollie_meta'],
            ['SelectedPaymentMethod', 'mollie_meta'],
            ['Order', 'mollie_redirect_url'],
            ['Order', 'mollie_payment_token'],
            ['PaymentMethodInput', 'mollie_card_token'],
            ['PaymentMethodInput', 'mollie_selected_issuer'],
            ['PlaceOrderInput', 'mollie_return_url'],
        ];
    }

    public function testMollieTypesAreRemoved(): void
    {
        $typeNames = array_keys($this->getSchema()->getTypeMap());
        $this->assertContains('StoreConfig', $typeNames);

        $mollieTypeNames = array_values(array_filter(
            $typeNames,
            fn (string $typeName) => stripos($typeName, 'mollie') === 0
        ));
        $this->assertSame([], $mollieTypeNames);
    }

    private function getSchema(): Schema
    {
        return Bootstrap::getObjectManager()->get(SchemaGeneratorInterface::class)->generate();
    }
}
