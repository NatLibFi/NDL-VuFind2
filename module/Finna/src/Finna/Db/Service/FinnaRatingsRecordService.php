<?php

/**
 * Finna ratings-record service.
 *
 * PHP version 8
 *
 * Copyright (C) The National Library of Finland 2026.
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License version 2,
 * as published by the Free Software Foundation.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program; if not, see
 * <https://www.gnu.org/licenses/>.
 *
 * @category VuFind
 * @package  Database
 * @author   Minna Rönkä <minna.ronka@helsinki.fi>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     http://vufind.org   Main Site
 */

namespace Finna\Db\Service;

use Finna\Db\Entity\FinnaRatingsRecordEntityInterface;
use VuFind\Db\Entity\RatingsEntityInterface;
use VuFind\Db\Service\AbstractDbService;

/**
 * Finna ratings-record service.
 *
 * @category VuFind
 * @package  Database
 * @author   Minna Rönkä <minna.ronka@helsinki.fi>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development Wiki
 */
class FinnaRatingsRecordService extends AbstractDbService implements FinnaRatingsRecordServiceInterface
{
    /**
     * Create a FinnaRatingsRecord entity object.
     *
     * @return FinnaRatingsRecordEntityInterface
     */
    public function createEntity(): FinnaRatingsRecordEntityInterface
    {
        return $this->entityPluginManager->get(FinnaRatingsRecordEntityInterface::class);
    }

    /**
     * Find links by rating.
     *
     * @param RatingsEntityInterface $rating Rating
     *
     * @return FinnaRatingsRecordEntityInterface[]
     */
    public function findByRating(RatingsEntityInterface $rating): array
    {
        return $this->entityManager->getRepository(FinnaRatingsRecordEntityInterface::class)
            ->findBy(compact('rating'));
    }
}
