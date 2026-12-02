<?php

namespace TwbBundleTest;

use Laminas\ServiceManager\ServiceLocatorInterface;
use TwbBundle\Form\View\Helper\Factory\TwbBundleFormElementFactory;
use TwbBundle\Form\View\Helper\TwbBundleFormElement;
use TwbBundle\Options\Factory\ModuleOptionsFactory;
use TwbBundle\Options\ModuleOptions;
use TwbBundle\View\Helper\Navigation;
use TwbBundle\View\Helper\Navigation\PluginManager;
use TwbBundle\View\Helper\Navigation\TwbBundleMenu;

class FactoriesTest extends \PHPUnit\Framework\TestCase
{
    public function testModuleOptionsFactoryReadsTheTwbbundleConfigKey()
    {
        $container = Bootstrap::getServiceManager();
        $options = (new ModuleOptionsFactory())($container, ModuleOptions::class);

        $this->assertInstanceOf(ModuleOptions::class, $options);
        $this->assertEquals($container->get('config')['twbbundle']['ignoredViewHelpers'], $options->getIgnoredViewHelpers());
    }

    public function testLegacyCreateServiceMethodsBuildTheSameServices()
    {
        $options = new ModuleOptions(['ignoredViewHelpers' => ['file']]);
        $locator = $this->createMock(ServiceLocatorInterface::class);
        $locator->method('get')->willReturnMap([
            ['config', ['twbbundle' => ['ignoredViewHelpers' => ['file']]]],
            ['TwbBundle\Options\ModuleOptions', $options],
        ]);

        $this->assertEquals($options, (new ModuleOptionsFactory())->createService($locator));
        $this->assertInstanceOf(TwbBundleFormElement::class, (new TwbBundleFormElementFactory())->createService($locator));
    }

    public function testNavigationHelperIsReplacedWithTheTwbVariant()
    {
        $navigation = Bootstrap::getServiceManager()->get('ViewHelperManager')->get('navigation');

        $this->assertInstanceOf(Navigation::class, $navigation);
        $this->assertSame(Bootstrap::getServiceManager(), $navigation->getServiceLocator());

        $plugins = $navigation->getPluginManager();
        $this->assertInstanceOf(PluginManager::class, $plugins);
        $this->assertSame($plugins, $navigation->getPluginManager(), 'The plugin manager is lazily created once');
        $this->assertInstanceOf(TwbBundleMenu::class, $plugins->get('twbMenu'));
        $this->assertInstanceOf(TwbBundleMenu::class, $plugins->get('twbmenu'));
    }
}
