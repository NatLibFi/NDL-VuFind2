<?php

/**
 * Database service interface for comments.
 *
 * PHP version 8
 *
 * Copyright (C) The National Library of Finland 2024-2026.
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
 * @author   Ere Maijala <ere.maijala@helsinki.fi>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development:plugins:database_gateways Wiki
 */

namespace Finna\Db\Service;

use DateTime;
use Finna\Db\Entity\CommentsEntityInterface;
use VuFind\Db\Entity\UserEntityInterface;

/**
 * Database service interface for comments.
 *
 * @category VuFind
 * @package  Database
 * @author   Ere Maijala <ere.maijala@helsinki.fi>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development:plugins:database_gateways Wiki
 */
interface CommentsServiceInterface extends \VuFind\Db\Service\CommentsServiceInterface
{
    /**
     * Mark comment as inappropriate.
     *
     * @param UserEntityInterface $user      User object
     * @param int                 $commentId Comment ID
     * @param string              $reason    Reason
     * @param string              $message   Expand given reason
     * @param string              $sessionId Session ID
     *
     * @return void
     */
    public function markCommentInappropriate(
        UserEntityInterface $user,
        int $commentId,
        string $reason,
        string $message,
        string $sessionId
    ): void;

    /**
     * Get inappropriate comments for a record reported by the given user.
     *
     * @param ?UserEntityInterface $user     Reporter, or null to use current session
     * @param string               $recordId Record ID
     * @param string               $source   Record source
     *
     * @return CommentsEntityInterface[]
     */
    public function getInappropriateForRecord(?UserEntityInterface $user, string $recordId, string $source): array;

    /**
     * Edit comment.
     *
     * @param UserEntityInterface $user      User object or identifier
     * @param int                 $commentId Comment ID
     * @param string              $comment   Comment
     *
     * @return void
     */
    public function editComment(UserEntityInterface $user, int $commentId, string $comment);

    /**
     * Find comments by a user.
     *
     * Note: Returns also hidden comments.
     *
     * @param string              $id       Record ID to look up
     * @param string              $source   Source of record to look up
     * @param UserEntityInterface $user     User object or identifier
     * @param ?DateTime           $fromDate Optional creation start date
     *
     * @return CommentsEntityInterface[]
     */
    public function findCommentsForRecordByUser(
        string $id,
        string $source,
        UserEntityInterface $user,
        ?DateTime $fromDate
    ): array;

    /**
     * Link the comment to multiple records by creating finna_comments_record links.
     *
     * @param int|CommentsEntityInterface $commentOrId Comment object or identifier
     * @param array                       $recordIds   Record IDs
     *
     * @return void
     */
    public function addRecordLinks(int|CommentsEntityInterface $commentOrId, array $recordIds): void;

    /**
     * Get a batch of entities.
     *
     * @param ?int $lastId    ID of last retrieved entity, or null to start from beginning
     * @param int  $batchSize Batch size
     *
     * @return CommentsEntityInterface[]
     */
    public function getEntityBatch(?int $lastId, int $batchSize): array;
}
