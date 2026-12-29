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

namespace HookAdminHome\Service;

use Propel\Runtime\ActiveQuery\Criteria;
use Propel\Runtime\ActiveQuery\ModelCriteria;
use Thelia\Core\Security\AccessManager;
use Thelia\Core\Security\Resource\AdminResources;
use Thelia\Core\Security\SecurityContext;
use Thelia\Domain\Sales\Service\PortfolioResolver;
use Thelia\Domain\SaleUnit\Access\AdminSaleUnitScope;
use Thelia\Model\OrderQuery;

/**
 * Who reads the figures of the dashboard. The sales are those of the whole shop: they need the right
 * on the orders, and neither a sales representative, who sees the customers of their portfolio only, nor an
 * administrator restricted to some sale units gets them.
 */
final readonly class ShopFiguresAccess
{
    /**
     * @param PortfolioResolver|null  $portfolioResolver null before Thelia 3.5, which has no sales representative
     * @param AdminSaleUnitScope|null $saleUnitScope     null on a core whose administrators all reach every sale unit
     */
    public function __construct(
        private SecurityContext $securityContext,
        private ?PortfolioResolver $portfolioResolver = null,
        private ?AdminSaleUnitScope $saleUnitScope = null,
    ) {
    }

    public function canViewSales(): bool
    {
        return $this->securityContext->isGranted(['ADMIN'], [AdminResources::ORDER], [], [AccessManager::VIEW])
            && true !== $this->portfolioResolver?->isRestricted()
            && true !== $this->saleUnitScope?->isRestricted();
    }

    /**
     * An administrator restricted to some sale units reaches their orders only, the national ones left out.
     */
    public function restrictToSaleUnits(OrderQuery $orders): void
    {
        $saleUnitIds = $this->saleUnitScope?->allowedSaleUnitIds();

        if (null !== $saleUnitIds) {
            $orders->filterBySaleUnitId($saleUnitIds, Criteria::IN);
        }
    }

    public function restrictToPortfolio(ModelCriteria $query, string $customerIdColumn): void
    {
        $this->portfolioResolver?->restrictQuery($query, $customerIdColumn);
    }
}
