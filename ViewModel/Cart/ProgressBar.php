<?php

declare(strict_types=1);

namespace Magelearn\FreeShippingProgressBar\ViewModel\Cart;

use Magento\Checkout\Model\Session;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Store\Model\ScopeInterface;

class ProgressBar implements ArgumentInterface
{
    private const CHECKOUT_CART_CONFIG_PATH = 'checkout/cart/';
    private const FREE_SHIPPING_CONFIG_PATH = 'carriers/freeshipping/';

    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly Session $session,
        private readonly PriceCurrencyInterface $priceCurrency
    ) {
    }

    public function getFreeShippingMinValue(): float
    {
        if ($this->isUsingCoreShippingConfiguration()) {
            return $this->getFreeShippingMethodMinValue();
        }

        return max(
            0.0,
            (float) $this->scopeConfig->getValue(
                self::CHECKOUT_CART_CONFIG_PATH . 'freeshipping_progress_min_total',
                ScopeInterface::SCOPE_STORE
            )
        );
    }

    public function getFreeShippingMethodMinValue(): float
    {
        return max(
            0.0,
            (float) $this->scopeConfig->getValue(
                self::FREE_SHIPPING_CONFIG_PATH . 'free_shipping_subtotal',
                ScopeInterface::SCOPE_STORE
            )
        );
    }

    public function isUsingCoreShippingConfiguration(): bool
    {
        return $this->scopeConfig->isSetFlag(
            self::CHECKOUT_CART_CONFIG_PATH . 'use_freeshipping_method_config',
            ScopeInterface::SCOPE_STORE
        );
    }

    public function isFreeShippingEnabled(): bool
    {
        if (!$this->isUsingCoreShippingConfiguration()) {
            return true;
        }

        return $this->scopeConfig->isSetFlag(
            self::FREE_SHIPPING_CONFIG_PATH . 'active',
            ScopeInterface::SCOPE_STORE
        );
    }

    public function getCurrentTotal(): float
    {
        return (float) $this->session->getQuote()->getSubtotalWithDiscount();
    }

    public function isFreeShippingEligible(): bool
    {
        if (!$this->isFreeShippingEnabled()) {
            return false;
        }

        return $this->getCurrentTotal() >= $this->getFreeShippingMinValue();
    }

    public function getFreeShippingDifference(): float
    {
        return max(
            0.0,
            $this->getFreeShippingMinValue() - $this->getCurrentTotal()
        );
    }

    public function getFreeShippingCompletionPercent(): float
    {
        $minimumAmount = $this->getFreeShippingMinValue();

        if ($minimumAmount <= 0.0) {
            return 100.0;
        }

        $percentage = ($this->getCurrentTotal() / $minimumAmount) * 100;

        return min(100.0, max(0.0, $percentage));
    }

    public function getFormattedPrice(
        float $price,
        int $precision = 2
    ): string {
        return $this->priceCurrency->format($price, false, $precision);
    }

    public function getProgressbarBackground(): string
    {
        return (string) $this->scopeConfig->getValue(
            self::CHECKOUT_CART_CONFIG_PATH . 'freeshipping_progress_color_field',
            ScopeInterface::SCOPE_STORE
        );
    }
}