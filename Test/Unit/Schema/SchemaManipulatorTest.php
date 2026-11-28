<?php

declare(strict_types=1);

namespace Yireo\RemoveMollieEndpointsGraphQl\Test\Unit\Schema;

use Magento\Framework\GraphQl\Config\Element\Argument;
use Magento\Framework\GraphQl\Config\Element\Field;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yireo\GraphQlSchemaManipulation\Schema\ManipulationInterface;
use Yireo\RemoveMollieEndpointsGraphQl\Schema\SchemaManipulator;

class SchemaManipulatorTest extends TestCase
{
    #[DataProvider('getFields')]
    public function testManipulateFieldsConfig(Field $field, bool $removed): void
    {
        $config = (new SchemaManipulator())->manipulateFieldsConfig([$field->getName() => $field]);
        $this->assertSame($removed, !isset($config[$field->getName()]));
    }

    public static function getFields(): array
    {
        return [
            'regular field' => [new Field('products', 'Products', false, false, '', 'Magento\\Products'), false],
            'mollie field name' => [new Field('molliePaymentMethods', 'Output', false, false), true],
            'mollie snake case field name' => [new Field('mollie_meta', 'Meta', false, false), true],
            'mollie field name in uppercase' => [new Field('MOLLIE_meta', 'Meta', false, false), true],
            'mollie field name in pascal case' => [new Field('MollieFoo', 'String', false, false), true],
            'mollie type' => [new Field('meta', 'MolliePaymentMethodMeta', false, false), true],
            'type starting with mollie' => [new Field('meta', 'Molliefied', false, false), true],
            'mollie list type' => [new Field('issuers', '', false, true, 'MollieIssuer'), true],
            'mollie resolver' => [new Field('token', 'String', false, false, '', '\\Mollie\\Payment\\Resolver'), true],
            'mollie resolver without leading backslash' => [
                new Field('token', 'String', false, false, '', 'Mollie\\Payment\\Resolver'),
                true,
            ],
            'mollie argument type' => [
                new Field('start', 'String', false, false, '', '', '', [
                    'input' => new Argument('input', 'MollieTransactionInput', 'MollieTransactionInput', '', false, false),
                ]),
                true,
            ],
            'mollie list argument type' => [
                new Field('start', 'String', false, false, '', '', '', [
                    'input' => new Argument('input', 'ObjectArrayArgument', '', '', false, true, 'MollieTransactionInput'),
                ]),
                true,
            ],
            'mollie type in second argument' => [
                new Field('start', 'String', false, false, '', '', '', [
                    'id' => new Argument('id', 'Int', 'Int', '', false, false),
                    'input' => new Argument('input', 'MollieTransactionInput', 'MollieTransactionInput', '', false, false),
                ]),
                true,
            ],
            'regular arguments' => [
                new Field('products', 'Products', false, false, '', '', '', [
                    'search' => new Argument('search', 'String', 'String', '', false, false),
                    'filter' => new Argument('filter', 'ProductAttributeFilterInput', '', '', false, false),
                ]),
                false,
            ],
            'empty type and resolver' => [new Field('foo', '', false, false), false],
            'name containing mollie' => [new Field('notmollie', 'String', false, false), false],
            'type containing mollie' => [new Field('foo', 'NotMollieType', false, false), false],
            'resolver containing mollie' => [new Field('foo', 'String', false, false, '', 'Vendor\\Mollie\\Foo'), false],
        ];
    }

    public function testRemovesByConfigKey(): void
    {
        $config = (new SchemaManipulator())->manipulateFieldsConfig(['mollieFoo' => 'bar', 'foo' => 'bar']);
        $this->assertSame(['foo' => 'bar'], $config);
    }

    public function testKeepsOrderAndKeysOfRemainingFields(): void
    {
        $products = new Field('products', 'Products', false, false);
        $cart = new Field('cart', 'Cart', false, false);
        $config = (new SchemaManipulator())->manipulateFieldsConfig([
            'products' => $products,
            'molliePaymentMethods' => new Field('molliePaymentMethods', 'Output', false, false),
            'cart' => $cart,
            'meta' => new Field('meta', 'MolliePaymentMethodMeta', false, false),
        ]);

        $this->assertSame(['products' => $products, 'cart' => $cart], $config);
    }

    public function testReturnsEmptyConfigUnchanged(): void
    {
        $this->assertSame([], (new SchemaManipulator())->manipulateFieldsConfig([]));
    }

    public function testReturnsConfigWithoutMollieFieldsUnchanged(): void
    {
        $config = [
            'products' => new Field('products', 'Products', false, false),
            'cart' => new Field('cart', 'Cart', false, false, '', 'Magento\\QuoteGraphQl\\Model\\Resolver\\Cart'),
        ];

        $this->assertSame($config, (new SchemaManipulator())->manipulateFieldsConfig($config));
    }

    public function testImplementsManipulationInterface(): void
    {
        $this->assertInstanceOf(ManipulationInterface::class, new SchemaManipulator());
    }
}
