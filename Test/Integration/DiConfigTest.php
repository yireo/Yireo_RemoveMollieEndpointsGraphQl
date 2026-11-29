<?php

declare(strict_types=1);

namespace Yireo\RemoveMollieEndpointsGraphQl\Test\Integration;

use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQlSchemaStitching\GraphQlReader;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Yireo\GraphQlSchemaManipulation\Plugin\AddSchemaManipulators;
use Yireo\GraphQlSchemaManipulation\Plugin\ManipulateSchemaConfig;

class DiConfigTest extends TestCase
{
    /**
     * @magentoAppArea graphql
     */
    public function testFieldManipulatorIsRegisteredInGraphQlArea(): void
    {
        $config = $this->getFieldsConfig();
        $result = Bootstrap::getObjectManager()->create(AddSchemaManipulators::class)->manipulateFieldsConfig($config);

        $this->assertSame(['products'], array_keys($result));
    }

    /**
     * @magentoAppArea frontend
     */
    public function testFieldManipulatorIsNotRegisteredInFrontendArea(): void
    {
        $config = $this->getFieldsConfig();
        $result = Bootstrap::getObjectManager()->create(AddSchemaManipulators::class)->manipulateFieldsConfig($config);

        $this->assertSame(['products', 'molliePaymentMethods'], array_keys($result));
    }

    /**
     * @magentoAppArea frontend
     */
    public function testSchemaConfigManipulatorIsRegisteredGlobally(): void
    {
        $plugin = Bootstrap::getObjectManager()->create(ManipulateSchemaConfig::class);
        $reader = Bootstrap::getObjectManager()->get(GraphQlReader::class);
        $result = $plugin->afterRead($reader, [
            'Query' => [
                'name' => 'Query',
                'type' => 'graphql_type',
                'fields' => [
                    'products' => ['name' => 'products', 'type' => 'Products', 'arguments' => []],
                    'molliePaymentMethods' => [
                        'name' => 'molliePaymentMethods',
                        'type' => 'MolliePaymentMethodsOutput',
                        'arguments' => [],
                    ],
                ],
            ],
            'MolliePaymentMethodsOutput' => [
                'name' => 'MolliePaymentMethodsOutput',
                'type' => 'graphql_type',
                'fields' => [],
            ],
        ]);

        $this->assertSame(['Query'], array_keys($result));
        $this->assertSame(['products'], array_keys($result['Query']['fields']));
    }

    /**
     * @return Field[]
     */
    private function getFieldsConfig(): array
    {
        return [
            'products' => new Field('products', 'Products', false, false),
            'molliePaymentMethods' => new Field('molliePaymentMethods', 'MolliePaymentMethodsOutput', false, false),
        ];
    }
}
