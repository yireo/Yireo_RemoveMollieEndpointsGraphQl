<?php

declare(strict_types=1);

namespace Yireo\RemoveMollieEndpointsGraphQl\Test\Integration;

use Magento\Framework\Module\ModuleList;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Yireo\IntegrationTestHelper\Test\Integration\Traits\AssertModuleIsEnabled;
use Yireo\IntegrationTestHelper\Test\Integration\Traits\AssertModuleIsRegistered;

class ModuleTest extends TestCase
{
    use AssertModuleIsEnabled;
    use AssertModuleIsRegistered;

    public function testModuleIsEnabled(): void
    {
        $this->assertModuleIsRegistered('Yireo_RemoveMollieEndpointsGraphQl');
        $this->assertModuleIsEnabled('Yireo_RemoveMollieEndpointsGraphQl');
        $this->assertModuleIsEnabled('Yireo_GraphQlSchemaManipulation');
        $this->assertModuleIsEnabled('Magento_GraphQl');
    }

    public function testModuleIsLoadedAfterItsDependencies(): void
    {
        $moduleNames = Bootstrap::getObjectManager()->create(ModuleList::class)->getNames();
        $position = array_search('Yireo_RemoveMollieEndpointsGraphQl', $moduleNames, true);

        foreach (['Magento_GraphQl', 'Yireo_GraphQlSchemaManipulation'] as $dependency) {
            $this->assertLessThan(
                $position,
                array_search($dependency, $moduleNames, true),
                $dependency . ' should be loaded before Yireo_RemoveMollieEndpointsGraphQl'
            );
        }
    }
}
