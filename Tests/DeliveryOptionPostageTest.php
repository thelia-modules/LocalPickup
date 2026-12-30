<?php

declare(strict_types=1);

/*
 * This file is part of the Thelia package.
 * http://www.thelia.net
 *
 * (c) OpenStudio <info@thelia.net>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace LocalPickup\Tests;

use LocalPickup\EventListeners\APIListener;
use LocalPickup\LocalPickup;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\RequestStack;
use Thelia\Api\Bridge\Propel\Event\DeliveryModuleOptionEvent;
use Thelia\Model\ConfigQuery;
use Thelia\Model\CountryQuery;
use Thelia\Model\ModuleQuery;
use Thelia\Model\TaxRuleCountry;
use Thelia\Test\IntegrationTestCase;

/**
 * The delivery step shows the postage the order is then charged, tax included.
 */
final class DeliveryOptionPostageTest extends IntegrationTestCase
{
    #[DataProvider('taxes')]
    public function testTheOptionShowsWhatTheOrderIsCharged(bool $taxed, float $postage, float $tax): void
    {
        $country = CountryQuery::create()->findOneByIsoalpha2('FR') ?? self::fail('No France.');
        $taxRuleId = 0;

        if ($taxed) {
            $fixtures = $this->createFixtureFactory();
            $taxRule = $fixtures->taxRule(['isDefault' => false]);
            $taxRuleId = (int) $taxRule->getId();
            (new TaxRuleCountry())
                ->setTaxRule($taxRule)
                ->setCountry($country)
                ->setTax($fixtures->tax())
                ->setPosition(1)
                ->save($this->getPropelConnection());
        }

        ConfigQuery::write('taxrule_id_delivery_module', $taxRuleId);
        LocalPickup::setConfigValue(LocalPickup::PRICE_VAR_NAME, 5);

        $module = ModuleQuery::create()->findOneByCode('LocalPickup') ?? self::fail('The module is not registered.');
        $event = new DeliveryModuleOptionEvent($module, country: $country);
        // Without a request, as a command or a script asks.
        (new APIListener(new RequestStack()))->getDeliveryModuleOptions($event);
        $option = $event->getDeliveryModuleOptions()[0];

        self::assertEqualsWithDelta($postage, $option->getPostage(), 0.0001);
        self::assertEqualsWithDelta($tax, $option->getPostageTax(), 0.0001);
        self::assertEqualsWithDelta(5.0, $option->getPostageUntaxed(), 0.0001);
    }

    /**
     * @return iterable<string, array{bool, float, float}>
     */
    public static function taxes(): iterable
    {
        yield 'a tax rule for the delivery' => [true, 6.0, 1.0];
        yield 'none' => [false, 5.0, 0.0];
    }
}
