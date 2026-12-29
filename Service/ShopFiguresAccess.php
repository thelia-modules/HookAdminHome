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

use Thelia\Core\Security\AccessManager;
use Thelia\Core\Security\Resource\AdminResources;
use Thelia\Core\Security\SecurityContext;

/**
 * Who reads the figures of the dashboard. The sales are those of the whole shop: they need the right
 * on the orders.
 */
final readonly class ShopFiguresAccess
{
    public function __construct(
        private SecurityContext $securityContext,
    ) {
    }

    public function canViewSales(): bool
    {
        return $this->securityContext->isGranted(['ADMIN'], [AdminResources::ORDER], [], [AccessManager::VIEW]);
    }
}
