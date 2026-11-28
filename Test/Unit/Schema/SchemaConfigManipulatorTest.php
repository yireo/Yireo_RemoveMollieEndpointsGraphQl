<?php

declare(strict_types=1);

namespace Yireo\RemoveMollieEndpointsGraphQl\Test\Unit\Schema;

use PHPUnit\Framework\TestCase;
use Yireo\GraphQlSchemaManipulation\Schema\SchemaConfigEditor;
use Yireo\GraphQlSchemaManipulation\Schema\SchemaConfigManipulatorInterface;
use Yireo\RemoveMollieEndpointsGraphQl\Schema\SchemaConfigManipulator;

class SchemaConfigManipulatorTest extends TestCase
{
    public function testRemovesMollieTypes(): void
    {
        $schemaConfig = $this->manipulate($this->getSchemaConfig());

        foreach (array_keys($schemaConfig) as $typeName) {
            $this->assertDoesNotMatchRegularExpression('/^mollie/i', $typeName);
        }

        $this->assertSame(
            ['Query', 'Mutation', 'Cart', 'AvailablePaymentMethod', 'PaymentMethodInput', 'PaymentInterface',
                'CheckmoPayment', 'PaymentUnion', 'PaymentStatusEnum'],
            array_keys($schemaConfig)
        );
    }

    public function testRemovesMollieFields(): void
    {
        $schemaConfig = $this->manipulate($this->getSchemaConfig());

        $this->assertSame(['products'], array_keys($schemaConfig['Query']['fields']));
        $this->assertSame(['placeOrder'], array_keys($schemaConfig['Mutation']['fields']));
        $this->assertSame(['id'], array_keys($schemaConfig['Cart']['fields']));
        $this->assertSame(['code'], array_keys($schemaConfig['AvailablePaymentMethod']['fields']));
        $this->assertSame(['code'], array_keys($schemaConfig['PaymentMethodInput']['fields']));
    }

    public function testRemovesFieldsFromImplementingTypesOfInterface(): void
    {
        $schemaConfig = $this->manipulate($this->getSchemaConfig());

        $this->assertSame(['code'], array_keys($schemaConfig['PaymentInterface']['fields']));
        $this->assertSame(['code', 'title'], array_keys($schemaConfig['CheckmoPayment']['fields']));
    }

    public function testRemovesMollieReferencesFromImplementsAndUnions(): void
    {
        $schemaConfig = $this->manipulate($this->getSchemaConfig());

        $this->assertSame(['PaymentInterface'], array_keys($schemaConfig['CheckmoPayment']['implements']));
        $this->assertSame(['CheckmoPayment'], $schemaConfig['PaymentUnion']['types']);
    }

    public function testKeepsRegularSchemaConfigUnchanged(): void
    {
        $schemaConfig = [
            'Query' => $this->createType('Query', [
                'products' => $this->createField('products', 'Products', 'Magento\\Products', [
                    'search' => ['name' => 'search', 'type' => 'String'],
                ]),
                'notmollie' => $this->createField('notmollie', 'NotMollieType', 'Vendor\\Mollie\\Foo'),
            ]),
            'PaymentStatusEnum' => ['name' => 'PaymentStatusEnum', 'type' => 'graphql_enum', 'items' => []],
        ];

        $this->assertSame($schemaConfig, $this->manipulate($schemaConfig));
    }

    public function testReturnsEmptySchemaConfigUnchanged(): void
    {
        $this->assertSame([], $this->manipulate([]));
    }

    public function testImplementsSchemaConfigManipulatorInterface(): void
    {
        $this->assertInstanceOf(
            SchemaConfigManipulatorInterface::class,
            new SchemaConfigManipulator(new SchemaConfigEditor())
        );
    }

    private function manipulate(array $schemaConfig): array
    {
        return (new SchemaConfigManipulator(new SchemaConfigEditor()))->manipulate($schemaConfig);
    }

    private function getSchemaConfig(): array
    {
        return [
            'Query' => $this->createType('Query', [
                'products' => $this->createField('products', 'Products', 'Magento\\Products'),
                'molliePaymentMethods' => $this->createField(
                    'molliePaymentMethods',
                    'MolliePaymentMethodsOutput',
                    'Mollie\\Payment\\GraphQL\\Resolver\\General\\MolliePaymentMethods',
                    ['input' => ['name' => 'input', 'type' => 'MolliePaymentMethodsInput']]
                ),
            ]),
            'Mutation' => $this->createType('Mutation', [
                'placeOrder' => $this->createField('placeOrder', 'PlaceOrderOutput', 'Magento\\PlaceOrder'),
                'startTransaction' => $this->createField('startTransaction', 'String', '', [
                    'input' => ['name' => 'input', 'type' => 'ObjectArrayArgument', 'itemType' => 'MollieTransactionInput'],
                ]),
            ]),
            'Cart' => $this->createType('Cart', [
                'id' => $this->createField('id', 'String'),
                'issuers' => [
                    'name' => 'issuers',
                    'type' => 'ObjectArrayOutputField',
                    'itemType' => 'MollieIssuer',
                    'arguments' => [],
                ],
            ]),
            'AvailablePaymentMethod' => $this->createType('AvailablePaymentMethod', [
                'code' => $this->createField('code', 'String'),
                'meta' => $this->createField('meta', 'MolliePaymentMethodMeta'),
                'token' => $this->createField('token', 'String', '\\Mollie\\Payment\\GraphQL\\Resolver\\PaymentToken'),
            ]),
            'PaymentMethodInput' => [
                'name' => 'PaymentMethodInput',
                'type' => 'graphql_input',
                'fields' => [
                    'code' => $this->createField('code', 'String'),
                    'mollie_card_token' => $this->createField('mollie_card_token', 'String'),
                ],
            ],
            'PaymentInterface' => [
                'name' => 'PaymentInterface',
                'type' => 'graphql_interface',
                'typeResolver' => 'Magento\\PaymentTypeResolver',
                'fields' => [
                    'code' => $this->createField('code', 'String'),
                    'mollie_meta' => $this->createField('mollie_meta', 'String'),
                ],
            ],
            'CheckmoPayment' => $this->createType('CheckmoPayment', [
                'code' => $this->createField('code', 'String'),
                'title' => $this->createField('title', 'String'),
                'mollie_meta' => $this->createField('mollie_meta', 'String'),
            ], [
                'PaymentInterface' => ['interface' => 'PaymentInterface', 'copyFields' => true],
                'MollieInterface' => ['interface' => 'MollieInterface', 'copyFields' => true],
            ]),
            'PaymentUnion' => [
                'name' => 'PaymentUnion',
                'type' => 'graphql_union',
                'types' => ['MolliePaymentMethod', 'CheckmoPayment'],
            ],
            'PaymentStatusEnum' => ['name' => 'PaymentStatusEnum', 'type' => 'graphql_enum', 'items' => []],
            'MollieStoreConfig' => $this->createType('MollieStoreConfig', [
                'live_mode' => $this->createField('live_mode', 'Boolean'),
            ]),
            'MollieInterface' => [
                'name' => 'MollieInterface',
                'type' => 'graphql_interface',
                'fields' => ['id' => $this->createField('id', 'String')],
            ],
            'MolliePaymentMethod' => $this->createType('MolliePaymentMethod', [
                'code' => $this->createField('code', 'String'),
            ]),
            'MollieTransactionInput' => [
                'name' => 'MollieTransactionInput',
                'type' => 'graphql_input',
                'fields' => ['cart_id' => $this->createField('cart_id', 'String')],
            ],
            'molliePaymentStatusEnum' => ['name' => 'molliePaymentStatusEnum', 'type' => 'graphql_enum', 'items' => []],
        ];
    }

    private function createType(string $name, array $fields, array $implements = []): array
    {
        return ['name' => $name, 'type' => 'graphql_type', 'fields' => $fields, 'implements' => $implements];
    }

    private function createField(string $name, string $type, string $resolver = '', array $arguments = []): array
    {
        $field = ['name' => $name, 'type' => $type, 'required' => false, 'arguments' => $arguments];
        if ($resolver !== '') {
            $field['resolver'] = $resolver;
        }

        return $field;
    }
}
