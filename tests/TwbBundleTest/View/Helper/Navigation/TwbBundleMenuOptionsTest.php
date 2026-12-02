<?php

namespace TwbBundleTest\View\Helper\Navigation;

use Laminas\I18n\Translator\TranslatorInterface;
use Laminas\Navigation\Navigation;
use TwbBundle\View\Helper\Navigation\TwbBundleMenu;

class TwbBundleMenuOptionsTest extends AbstractTest
{
    // @codingStandardsIgnoreStart
    protected $_helperName = TwbBundleMenu::class;
    // @codingStandardsIgnoreEnd

    protected function setUp(): void
    {
        parent::setUp();
        $this->_helper->setServiceLocator($this->serviceManager);
    }

    public function testAccessorsAreFluent()
    {
        $this->assertSame($this->_helper, $this->_helper->setUlId('main-nav'));
        $this->assertSame($this->_helper, $this->_helper->setLiClass('nav-item'));
        $this->assertSame($this->_helper, $this->_helper->setSubUlClass('sub'));
        $this->assertSame($this->_helper, $this->_helper->setUseCaret(false));

        $this->assertSame('main-nav', $this->_helper->getUlId());
        $this->assertSame('nav-item', $this->_helper->getLiClass());
        $this->assertSame('sub', $this->_helper->getSubUlClass());
        $this->assertFalse($this->_helper->getUseCaret());
    }

    public function testCustomIdsAndClassesAreRendered()
    {
        $html = $this->_helper
            ->setUlId('main-nav')
            ->setLiClass('nav-item')
            ->setSubUlClass('sub-menu')
            ->setUseCaret(false)
            ->renderMenu('Navigation');

        $this->assertStringStartsWith('<ul id="main-nav" class="nav">', $html);
        $this->assertStringContainsString('<ul class="sub-menu">', $html);
        $this->assertStringContainsString('<li class="nav-item active dropdown">', $html);
        $this->assertStringNotContainsString('<span class="caret"></span>', $html);
        $this->assertSame(1, substr_count($html, 'id="main-nav"'), 'Only the root list carries the id');
    }

    public function testOnlyActiveBranchHidesInactiveBranches()
    {
        $html = $this->_helper->renderMenu('Navigation', ['onlyActiveBranch' => true]);

        $this->assertStringContainsString('Page 2.2.2', $html);
        $this->assertStringNotContainsString('Page 1.1', $html);
        $this->assertStringNotContainsString('Page 3.1', $html);
    }

    public function testOnlyActiveBranchWithMaxDepthAcceptsSiblingsOfTheActivePage()
    {
        $html = $this->_helper->renderMenu('Navigation', ['onlyActiveBranch' => true, 'maxDepth' => 1]);

        $this->assertStringContainsString('Page 2.1', $html);
        $this->assertStringNotContainsString('Page 2.2.1', $html);
    }

    public function testDeepestMenuRendersTheActiveLeafAndItsSiblings()
    {
        $html = $this->_helper
            ->setUlId('deep')
            ->renderMenu('Navigation', ['onlyActiveBranch' => true, 'renderParents' => false, 'ulClass' => 'deepest']);

        $this->assertStringStartsWith('<ul id="deep" class="deepest">', $html);
        $this->assertStringContainsString('Page 2.3.3.1', $html);
        $this->assertStringContainsString('Page 2.3.3.2', $html);
        $this->assertStringContainsString('<li class="active">', $html);
        $this->assertStringNotContainsString('Page 2.3.1<', $html);
    }

    public function testDeepestMenuRendersSiblingsWhenChildrenExceedMaxDepth()
    {
        $html = $this->_helper->renderMenu('Navigation', [
            'onlyActiveBranch' => true,
            'renderParents' => false,
            'maxDepth' => 1,
            'ulClass' => '',
        ]);

        $this->assertStringStartsWith('<ul>', $html);
        $this->assertStringContainsString('Page 2.1', $html);
        $this->assertStringContainsString('Page 2.2', $html);
    }

    public function testDeepestMenuIsEmptyWithoutAnActivePage()
    {
        $container = new Navigation([
            ['label' => 'Alone', 'uri' => 'alone'],
        ]);

        $this->assertSame('', $this->_helper->renderMenu($container, ['onlyActiveBranch' => true, 'renderParents' => false]));
    }

    public function testDeepestMenuIsEmptyWhenTheActivePageAboveMinDepthHasNoChildren()
    {
        $container = new Navigation([
            ['label' => 'Leaf', 'uri' => 'leaf', 'active' => true],
        ]);

        $this->assertSame('', $this->_helper->renderMenu($container, ['onlyActiveBranch' => true, 'renderParents' => false, 'minDepth' => 1]));
    }

    public function testDeepestMenuCanAddPageClassesToListItems()
    {
        $container = new Navigation([
            [
                'label' => 'Parent',
                'uri' => 'parent',
                'active' => true,
                'pages' => [
                    ['label' => 'Child', 'uri' => 'child', 'class' => 'special'],
                ],
            ],
        ]);

        $html = $this->_helper->renderMenu($container, [
            'onlyActiveBranch' => true,
            'renderParents' => false,
            'addClassToListItem' => true,
        ]);

        $this->assertStringContainsString('<li class="special">', $html);
    }

    public function testInvisiblePagesAreSkippedInTheDeepestMenu()
    {
        $container = new Navigation([
            [
                'label' => 'Parent',
                'uri' => 'parent',
                'active' => true,
                'pages' => [
                    ['label' => 'Shown', 'uri' => 'shown'],
                    ['label' => 'Hidden', 'uri' => 'hidden', 'visible' => false],
                ],
            ],
        ]);

        $html = $this->_helper->renderMenu($container, ['onlyActiveBranch' => true, 'renderParents' => false]);

        $this->assertStringContainsString('Shown', $html);
        $this->assertStringNotContainsString('Hidden', $html);
    }

    public function testNormalMenuCanAddPageClassesToListItemsAndSkipEscaping()
    {
        $container = new Navigation([
            ['label' => '<b>Bold</b>', 'uri' => 'bold', 'class' => 'strong'],
            ['label' => 'Plain', 'uri' => ''],
        ]);

        $html = $this->_helper->renderMenu($container, ['addClassToListItem' => true, 'escapeLabels' => false]);

        $this->assertStringContainsString('<li class=" strong">', $html);
        $this->assertStringContainsString('><b>Bold</b></a>', $html);
        $this->assertStringContainsString('<a href="&#x23;">Plain</a>', $html);
    }

    public function testLabelsAndTitlesAreTranslated()
    {
        $translator = $this->createMock(TranslatorInterface::class);
        $translator->method('translate')->willReturnCallback(function ($message, $textDomain) {
            return strtoupper($message) . '@' . $textDomain;
        });

        $container = new Navigation([
            ['label' => 'Home', 'title' => 'Go home', 'uri' => 'home'],
        ]);

        $html = $this->_helper
            ->setTranslator($translator, 'menu')
            ->renderMenu($container);

        $this->assertStringContainsString('>HOME@menu</a>', $html);
        $this->assertStringContainsString('title="GO&#x20;HOME&#x40;menu"', $html);
    }
}
