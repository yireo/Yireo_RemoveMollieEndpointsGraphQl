<?php

declare(strict_types=1);

namespace Yireo\RemoveMollieEndpointsGraphQl\Test\Integration;

use Magento\Framework\GraphQl\Schema\Type\TypeRegistry;
use Magento\Framework\Serialize\SerializerInterface;
use Magento\Framework\Webapi\Request;
use Magento\GraphQl\Service\GraphQlRequest;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * @magentoAppArea graphql
 */
class GraphQlQueryTest extends TestCase
{
    public function testRegularQueryStillWorks(): void
    {
        $result = $this->query('{ storeConfig { store_code } }');

        $this->assertArrayNotHasKey('errors', $result, (string)json_encode($result));
        $this->assertSame('default', $result['data']['storeConfig']['store_code']);
    }

    #[DataProvider('getMollieQueries')]
    public function testMollieQueryIsRejected(string $query, string $fieldName, string $typeName): void
    {
        $result = $this->query($query);
        $expectedMessage = sprintf('Cannot query field "%s" on type "%s".', $fieldName, $typeName);

        $this->assertArrayHasKey('errors', $result, (string)json_encode($result));
        $this->assertContains($expectedMessage, array_column($result['errors'], 'message'), (string)json_encode($result));
    }

    public static function getMollieQueries(): array
    {
        return [
            'store config' => ['{ storeConfig { mollie { live_mode } } }', 'mollie', 'StoreConfig'],
            'payment methods' => ['{ molliePaymentMethods { methods { code } } }', 'molliePaymentMethods', 'Query'],
            'customer order' => ['{ mollieCustomerOrder(hash: "foo") { id } }', 'mollieCustomerOrder', 'Query'],
            'restore cart' => [
                'mutation { mollieRestoreCart(input: {cart_id: "foo"}) { cart { id } } }',
                'mollieRestoreCart',
                'Mutation',
            ],
            'process transaction' => [
                'mutation { mollieProcessTransaction(input: {payment_token: "foo"}) { paymentStatus } }',
                'mollieProcessTransaction',
                'Mutation',
            ],
        ];
    }

    private function query(string $query): array
    {
        $objectManager = Bootstrap::getObjectManager();
        $objectManager->get(TypeRegistry::class)->_resetState();
        $objectManager->get(Request::class)->getHeaders()->clearHeaders();
        // @phpstan-ignore class.notFound
        $response = $objectManager->create(GraphQlRequest::class)->send($query);

        return $objectManager->get(SerializerInterface::class)->unserialize($response->getContent());
    }
}
