<?php

/**
 * Entity model interface for finna_ratings_record table.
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
 * @link     https://vufind.org/wiki/development:plugins:database_gateways Wiki
 */

namespace Finna\Db\Entity;

use VuFind\Db\Entity\EntityInterface;
use VuFind\Db\Entity\RatingsEntityInterface;

/**
 * Entity model interface for finna_ratings_record table.
 *
 * @category VuFind
 * @package  Database
 * @author   Minna Rönkä <minna.ronka@helsinki.fi>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development:plugins:database_gateways Wiki
 */
interface FinnaRatingsRecordEntityInterface extends EntityInterface
{
    /**
     * Get identifier (returns null for an uninitialized or non-persisted object).
     *
     * @return ?int
     */
    public function getId(): ?int;

    /**
     * Get record ID.
     *
     * @return string
     */
    public function getRecordId(): string;

    /**
     * Set record ID.
     *
     * @param string $recordId Record ID
     *
     * @return static
     */
    public function setRecordId(string $recordId): static;

    /**
     * Get rating.
     *
     * @return RatingsEntityInterface
     */
    public function getRating(): RatingsEntityInterface;

    /**
     * Set rating.
     *
     * @param RatingsEntityInterface $rating Rating
     *
     * @return static
     */
    public function setRating(RatingsEntityInterface $rating): static;
}
