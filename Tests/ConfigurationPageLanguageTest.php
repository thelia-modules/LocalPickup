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

use LocalPickup\LocalPickup;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Thelia\Model\Lang;
use Thelia\Model\LangQuery;
use Thelia\Test\FixtureFactory;
use Thelia\Test\WebIntegrationTestCase;
use Thelia\Tests\Support\BackOffice\AdminSessionInjector;

/**
 * The configuration page reads the texts back in the language it saves them in.
 */
final class ConfigurationPageLanguageTest extends WebIntegrationTestCase
{
    private AdminSessionInjector $injector;
    private string $interfaceLocale = '';
    private string $otherLocale = '';

    protected function setUp(): void
    {
        parent::setUp();

        $this->injector = new AdminSessionInjector();
        $this->getService(EventDispatcherInterface::class)->addSubscriber($this->injector);
        // The back office in another language than the default one of the shop.
        $admin = (new FixtureFactory($this->getPropelConnection()))->admin();
        $admin->eraseCredentials();
        $this->injector->setAdmin($admin);

        $this->otherLocale = (string) Lang::getDefaultLanguage()->getLocale();
        $this->interfaceLocale = 'fr_FR' === $this->otherLocale ? 'en_US' : 'fr_FR';
        LocalPickup::setConfigValue(LocalPickup::DESCRIPTION_VAR_NAME, 'Other text', $this->otherLocale);
        LocalPickup::setConfigValue(LocalPickup::DESCRIPTION_VAR_NAME, 'Interface text', $this->interfaceLocale);
    }

    protected function tearDown(): void
    {
        $this->injector->clear();
        parent::tearDown();
    }

    public function testTheTextsOfTheInterfaceLanguageAreReadBackAsSaved(): void
    {
        self::assertSame('Interface text', $this->description($this->page('')));

        $this->save('', 'New interface text');

        self::assertSame('New interface text', $this->description($this->page('')));
        self::assertSame('New interface text', LocalPickup::getConfigValue(LocalPickup::DESCRIPTION_VAR_NAME, '', $this->interfaceLocale));
        self::assertSame('Other text', LocalPickup::getConfigValue(LocalPickup::DESCRIPTION_VAR_NAME, '', $this->otherLocale));
    }

    public function testAnotherLanguageIsEditedFromTheSelector(): void
    {
        $query = '?edit_language_id='.LangQuery::create()->findOneByLocale($this->otherLocale)?->getId();
        self::assertSame('Other text', $this->description($this->page($query)));

        $this->save($query, 'New other text');

        self::assertStringEndsWith('/admin/module/LocalPickup'.$query, (string) $this->client->getResponse()->headers->get('Location'));
        self::assertSame('New other text', LocalPickup::getConfigValue(LocalPickup::DESCRIPTION_VAR_NAME, '', $this->otherLocale));
        self::assertSame('Interface text', LocalPickup::getConfigValue(LocalPickup::DESCRIPTION_VAR_NAME, '', $this->interfaceLocale));
    }

    private function save(string $query, string $description): void
    {
        $form = $this->page($query)->filter('form[action$="/admin/module/localpickup/configure"]')->form();
        $form['config-localpickup[description]'] = $description;
        $this->client->submit($form);
        self::assertTrue($this->client->getResponse()->isRedirect());
    }

    private function description(Crawler $page): string
    {
        return $page->filter('textarea[name="config-localpickup[description]"]')->text();
    }

    private function page(string $query): Crawler
    {
        // The language of the interface is chosen on this very page: no other page has set the edition language.
        $language = ('' === $query ? '?' : '&').'lang='.substr($this->interfaceLocale, 0, 2);
        $page = $this->client->request('GET', '/admin/module/LocalPickup'.$query.$language);
        self::assertSame(200, $this->client->getResponse()->getStatusCode());

        return $page;
    }
}
