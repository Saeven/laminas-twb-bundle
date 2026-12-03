<?php

namespace TwbBundle\Form\View\Helper;

use Laminas\Form\View\Helper\FormMultiCheckbox;
use Laminas\Form\ElementInterface;

class TwbBundleFormMultiCheckbox extends FormMultiCheckbox
{
    /**
     * @param ElementInterface $oElement
     *
     * @return string
     * @see FormMultiCheckbox::render()
     */
    public function render(ElementInterface $oElement): string
    {
        $aElementOptions = $oElement->getOptions();

        // For inline multi-checkbox
        if (isset($aElementOptions['inline']) && $aElementOptions['inline'] == true) {
            $this->setSeparator('');
            $oElement->setLabelAttributes(['class' => 'checkbox-inline']);

            return sprintf('%s', parent::render($oElement));
        }

        $this->setSeparator('</div><div class="checkbox">');
        $oElement->setLabelAttributes(['class' => 'checkbox']);

        return sprintf('<div class="checkbox">%s</div>', parent::render($oElement));
    }
}
