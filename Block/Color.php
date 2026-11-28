<?php

declare(strict_types=1);

namespace Magelearn\FreeShippingProgressBar\Block;

use Magento\Config\Block\System\Config\Form\Field;
use Magento\Framework\Data\Form\Element\AbstractElement;

class Color extends Field
{
    protected function _getElementHtml(AbstractElement $element): String
    {
        $html = $element->getElementHtml();
        $elementId = json_encode($element->getHtmlId());
        $value = preg_match('/\A[a-fA-F0-9]{6}\z/', (string) $element->getValue())
            ? $element->getValue()
            : '00b052';

        $html .= '<script>
            require(["jquery", "colpick"], function($) {
                    var $input = $("#" + ' . $elementId . ');
                    $input.css("background-color", "#' . $value . '");
                    $input.colpick({
                        layout: "hex",
                        submit: 0,
                        colorScheme: "dark",
                        color: "#' . $value . '",
                        onChange: function(hsb, hex, rgb, el, bySetColor) {
                            $(el).css("background-color", "#" + hex);
                            if (!bySetColor) $(el).val(hex);
                        }
                    }).keyup(function() {
                        $(this).colpickSetColor(this.value);
                    });
                });
            </script>';
        return $html;
    }
}