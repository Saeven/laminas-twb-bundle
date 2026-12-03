<?php

namespace TwbBundleTest\Form\View\Helper;

use Laminas\Form\Element\Text;
use Laminas\Form\Form;
use Laminas\View\Renderer\PhpRenderer;
use TwbBundle\Form\View\Helper\TwbBundleFormErrors;
use TwbBundleTest\Bootstrap;

class TwbBundleFormErrorsRenderTest extends \PHPUnit\Framework\TestCase
{
    /**
     * @var TwbBundleFormErrors
     */
    protected $helper;

    public function setUp(): void
    {
        $helperManager = Bootstrap::getServiceManager()->get('ViewHelperManager');
        $renderer = new PhpRenderer();
        $this->helper = $helperManager->get('formErrors')->setView($renderer->setHelperPluginManager($helperManager));
    }

    private function invalidForm(): Form
    {
        $form = new Form('errors');
        $form->add((new Text('email'))->setLabel('Email')->setAttribute('id', 'email-field'));
        $form->add((new Text('name'))->setLabel('Name'));
        $form->getInputFilter()->get('email')->setRequired(true);
        $form->getInputFilter()->get('name')->setRequired(true);
        $form->setData([]);
        $form->isValid();

        return $form;
    }

    public function testUnvalidatedFormRendersNothing()
    {
        $form = new Form('errors');
        $form->add(new Text('email'));

        $this->assertNull(($this->helper)($form));
    }

    public function testValidFormRendersNothing()
    {
        $form = new Form('errors');
        $form->add(new Text('email'));
        $form->setData(['email' => 'someone@example.com']);
        $this->assertTrue($form->isValid());

        $this->assertNull(($this->helper)($form));
    }

    public function testInvalidFormRendersADangerAlertWithTheDefaultHeading()
    {
        $html = ($this->helper)($this->invalidForm());

        $this->assertStringStartsWith('<div class="alert-danger&#x20;alert">', $html);
        $this->assertStringContainsString('<h4>There were errors in the form submission</h4><ul><li>', $html);
        $this->assertStringEndsWith('</li></ul></div>', $html);
    }

    public function testFieldsWithAnIdLinkToTheField()
    {
        $html = ($this->helper)($this->invalidForm());

        $this->assertMatchesRegularExpression('#<a href="\#email-field">Email: [^<]+</a></li><li>Name: #', $html);
    }

    public function testCustomHeadingAndDismissableAlert()
    {
        $html = ($this->helper)($this->invalidForm(), 'Fix these', true);

        $this->assertStringContainsString('<h4>Fix these</h4>', $html);
        $this->assertStringContainsString('alert-dismissable', $html);
        $this->assertStringContainsString('data-dismiss="alert"', $html);
    }
}
