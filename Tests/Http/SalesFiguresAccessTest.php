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

namespace HookAdminHome\Tests\Http;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Thelia\Core\Security\AccessManager;
use Thelia\Core\Security\Resource\AdminResources;
use Thelia\Domain\Sales\Service\PortfolioResolver;
use Thelia\Test\WebIntegrationTestCase;
use Thelia\Tests\Support\BackOffice\AdminSessionInjector;

/**
 * The sales of the shop are read by an administrator holding the right on the orders, and by no
 * sales representative, whose reach is their portfolio.
 */
final class SalesFiguresAccessTest extends WebIntegrationTestCase
{
    private AdminSessionInjector $injector;

    protected function setUp(): void
    {
        parent::setUp();

        $this->injector = new AdminSessionInjector();
        $this->getService(EventDispatcherInterface::class)->addSubscriber($this->injector);
    }

    protected function tearDown(): void
    {
        $this->injector->clear();

        parent::tearDown();
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function routeProvider(): iterable
    {
        yield 'daily figures' => ['/admin/home/stats?month=11&year=2026'];
        yield 'monthly figures' => ['/admin/home/month-sales-block/11/2026'];
    }

    #[Test]
    #[DataProvider('routeProvider')]
    public function theFiguresNeedTheRightOnTheOrders(string $uri): void
    {
        $this->logIn([AdminResources::HOME, AdminResources::PRODUCT]);
        $this->client->request('GET', $uri);
        self::assertSame(403, $this->client->getResponse()->getStatusCode());

        $this->logIn([AdminResources::HOME, AdminResources::ORDER]);
        $this->client->request('GET', $uri);
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
    }

    #[Test]
    #[DataProvider('routeProvider')]
    public function theFiguresAreRefusedToASalesRepresentative(string $uri): void
    {
        $this->logInAsSalesRepresentative();
        $this->client->request('GET', $uri);

        self::assertSame(403, $this->client->getResponse()->getStatusCode());
    }

    #[Test]
    public function theDashboardOfAnAdministratorShowsTheSales(): void
    {
        $this->logIn([AdminResources::HOME, AdminResources::ORDER, AdminResources::CUSTOMER]);
        $page = $this->client->request('GET', '/admin/home');

        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        self::assertCount(1, $page->filter('#salesStatsTabs'));
        self::assertCount(1, $page->filter('#jqplot'));
    }

    #[Test]
    public function theDashboardOfASalesRepresentativeShowsTheirPortfolioOnly(): void
    {
        $factory = $this->createFixtureFactory();
        $factory->customer($factory->customerTitle());

        $this->logInAsSalesRepresentative();
        $page = $this->client->request('GET', '/admin/home');

        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        self::assertCount(0, $page->filter('#salesStatsTabs'));
        self::assertCount(0, $page->filter('#jqplot'));
        self::assertStringNotContainsString('jqplot', (string) $this->client->getResponse()->getContent());
        // Nothing is assigned to them: a counter shown, if the theme shows it at all, stays at zero.
        $counts = $page->filter('#block-information h2')->each(static fn ($count): string => trim($count->text()));
        self::assertSame([], array_diff($counts, ['0']));
    }

    private function logInAsSalesRepresentative(): void
    {
        if (!class_exists(PortfolioResolver::class)) {
            self::markTestSkipped('Sales representatives exist from Thelia 3.5.');
        }

        $this->logIn([AdminResources::HOME, AdminResources::ORDER, AdminResources::CUSTOMER], true);
    }

    /**
     * @param list<string> $resources
     */
    private function logIn(array $resources, bool $salesRepresentative = false): void
    {
        $admin = $this->createFixtureFactory()->restrictedAdmin(array_fill_keys($resources, [AccessManager::VIEW]));

        if ($salesRepresentative) {
            $admin->setIsSalesRep(1)->save();
        }

        $admin->eraseCredentials();
        $this->injector->setAdmin($admin);

        // Building the profile leaves a request without a session on the stack, which the pages would read.
        $requestStack = $this->getService(RequestStack::class);
        while (null !== ($request = $requestStack->getCurrentRequest()) && !$request->hasSession()) {
            $requestStack->pop();
        }
    }
}
