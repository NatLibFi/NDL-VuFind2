<?php

/**
 * Database service for ratings.
 *
 * PHP version 8
 *
 * Copyright (C) The National Library of Finland 2025-2026.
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
 * @author   Minna Rönkä <minna.ronka@helsinki.fi>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development:plugins:database_gateways Wiki
 */

namespace Finna\Db\Service;

use Finna\Db\Entity\FinnaRatingsRecordEntityInterface;
use Finna\Db\Entity\RatingsEntityInterface;
use VuFind\Db\Entity\ResourceEntityInterface;
use VuFind\Db\Entity\UserEntityInterface;
use VuFind\Db\Feature\DateTimeTrait;

use function is_int;

/**
 * Database service for ratings.
 *
 * @category VuFind
 * @package  Database
 * @author   Ere Maijala <ere.maijala@helsinki.fi>
 * @author   Minna Rönkä <minna.ronka@helsinki.fi>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development:plugins:database_gateways Wiki
 */
class RatingsService extends \VuFind\Db\Service\RatingsService implements RatingsServiceInterface
{
    use DateTimeTrait;

    /**
     * Create an entity object.
     *
     * @return RatingsEntityInterface
     */
    public function createEntity(): RatingsEntityInterface
    {
        return $this->entityPluginManager->get(RatingsEntityInterface::class);
    }

    /**
     * Get a batch of entities.
     *
     * @param ?int $lastId    ID of last retrieved entity, or null to start from beginning
     * @param int  $batchSize Batch size
     *
     * @return RatingsEntityInterface[]
     */
    public function getEntityBatch(?int $lastId, int $batchSize): array
    {
        $dql = 'SELECT r FROM ' . RatingsEntityInterface::class . ' r'
            . ' WHERE r.created != :zeroDate';
        $params = [
            'zeroDate' => $this->getNonNullableDateTimeFromNullable(null),
        ];
        if (null !== $lastId) {
            $dql .= ' AND r.id > :lastId';
            $params['lastId'] = $lastId;
        }
        $dql .= ' ORDER BY r.id';
        $query = $this->entityManager->createQuery($dql);
        $query->setParameters($params);
        $query->setMaxResults($batchSize);
        return $query->getResult();
    }

    /**
     * Get a rating by resource and user.
     *
     * @param ResourceEntityInterface $resource Resource
     * @param ?UserEntityInterface    $user     User
     *
     * @return ?RatingsEntityInterface
     */
    public function getByResourceAndUser(
        ResourceEntityInterface $resource,
        ?UserEntityInterface $user
    ): ?RatingsEntityInterface {
        return $this->entityManager->getRepository(RatingsEntityInterface::class)
            ->findOneBy(compact('resource', 'user'));
    }

    /**
     * Get average rating and rating count associated with the specified record.
     *
     * @param string $id     Record ID to look up
     * @param string $source Source of record to look up
     * @param ?int   $userId User ID, or null for all users
     *
     * @return array Array with keys count and rating (between 0 and 100)
     */
    public function getRecordRatings(string $id, string $source, ?int $userId): array
    {
        $resourceService = $this->getDbService(ResourceServiceInterface::class);
        $resource = $resourceService->getResourceByRecordId($id, $source);

        $ratingsRecordRepo = $this->entityManager->getRepository(FinnaRatingsRecordEntityInterface::class);
        $ratingsRecord = $ratingsRecordRepo->findBy(['recordId' => $id]);

        if (!$resource && !$ratingsRecord) {
            return [
                'count' => 0,
                'rating' => 0,
            ];
        }
        $terms = $parameters = [];
        if ($resource) {
            $terms[] = 'r.resource = :resource';
            $parameters['resource'] = $resource;
        }
        if ($ratingsRecord) {
            $terms[] = 'r IN (:ratingsRecord)';
            $parameters['ratingsRecord'] = array_map(fn ($r) => $r->getRating(), $ratingsRecord);
        }
        $dql = 'SELECT COUNT(r.id) AS count, AVG(r.rating) AS rating '
            . 'FROM ' . RatingsEntityInterface::class . ' r '
            . 'WHERE (' . implode(' OR ', $terms) . ')';

        if (null !== $userId) {
            $dql .= ' AND r.user = :user';
            $parameters['user'] = $userId;
        }

        $query = $this->entityManager->createQuery($dql);
        $query->setParameters($parameters);
        $result = $query->getSingleResult();
        return [
            'count' => $result['count'],
            'rating' => floor($result['rating'] ?? 0) ?? 0,
        ];
    }

    /**
     * Get rating breakdown for the specified record.
     *
     * @param string $id     Record ID to look up
     * @param string $source Source of record to look up
     * @param array  $groups Group definition (key => [min, max])
     *
     * @return array Array with keys count and rating (between 0 and 100) as well as
     * an groups array with ratings from lowest to highest
     */
    public function getCountsForRecord(
        string $id,
        string $source,
        array $groups
    ): array {
        $result = [
            'count' => 0,
            'rating' => 0,
            'groups' => [],
        ];
        foreach (array_keys($groups) as $key) {
            $result['groups'][$key] = 0;
        }

        $resourceService = $this->getDbService(ResourceServiceInterface::class);
        $resource = $resourceService->getResourceByRecordId($id, $source);

        $ratingsRecordRepo = $this->entityManager->getRepository(FinnaRatingsRecordEntityInterface::class);
        $ratingsRecord = $ratingsRecordRepo->findBy(['recordId' => $id]);

        if (!$resource && !$ratingsRecord) {
            return $result;
        }

        $terms = $parameters = [];
        if ($resource) {
            $terms[] = 'r.resource = :resource';
            $parameters['resource'] = $resource;
        }
        if ($ratingsRecord) {
            $terms[] = 'r IN (:ratingsRecord)';
            $parameters['ratingsRecord'] = array_map(fn ($r) => $r->getRating(), $ratingsRecord);
        }

        $dql = 'SELECT COUNT(r.id) AS count, r.rating AS rating '
            . 'FROM ' . RatingsEntityInterface::class . ' r '
            . 'WHERE (' . implode(' OR ', $terms) . ')'
            . 'GROUP BY rating';

        $query = $this->entityManager->createQuery($dql);

        $query->setParameters($parameters);
        $queryResult = $query->getResult();

        $ratingTotal = 0;
        $groupCount = 0;
        foreach ($queryResult as $rating) {
            $result['count'] += $rating['count'];
            $ratingTotal += $rating['rating'];
            ++$groupCount;
            foreach ($groups as $key => $range) {
                if (
                    $rating['rating'] >= $range[0]
                    && $rating['rating'] <= $range[1]
                ) {
                    $result['groups'][$key] = ($result['groups'][$key] ?? 0)
                        + $rating['count'];
                }
            }
        }
        $result['rating'] = $groupCount ? floor($ratingTotal / $groupCount) : 0;
        return $result;
    }

    /**
     * Link the rating to multiple records by creating finna_ratings_record links.
     *
     * @param int|RatingsEntityInterface $ratingOrId Rating object or identifier
     * @param array                      $recordIds  Record IDs
     *
     * @return void
     */
    public function addRecordLinks(int|RatingsEntityInterface $ratingOrId, array $recordIds): void
    {

        if (
            !($rating = is_int($ratingOrId)
            ? $this->getEntityById(RatingsEntityInterface::class, $ratingOrId)
            : $ratingOrId)
        ) {
            throw new \Exception('Rating not found');
        }
        // Only handle records that are not already linked to the rating
        $ratingRecordsService = $this->getDbService(FinnaRatingsRecordServiceInterface::class);
        $ratingLinks = $ratingRecordsService->findByRating($rating);
        $linkedRecordIds = array_map(fn ($r) => $r->getRecordId(), $ratingLinks);
        $missingRecordIds = array_diff($recordIds, $linkedRecordIds);

        // Add links and flush only once in the end:
        foreach ($missingRecordIds as $recordId) {
            $ratingsRecord = $ratingRecordsService->createEntity();
            $ratingsRecord->setRating($rating)
                ->setRecordId($recordId);
            $this->entityManager->persist($ratingsRecord);
        }
        $this->entityManager->flush();
    }

    /**
     * Add or update user's rating for a resource.
     *
     * @param ResourceEntityInterface|int $resourceOrId Resource to add or update rating.
     * @param UserEntityInterface|int     $userOrId     User
     * @param ?int                        $rating       Rating (null to delete)
     *
     * @throws \Exception
     * @return ?RatingsEntityInterface Entity of rating added, deleted or updated (or null if nothing was done)
     */
    public function addOrUpdateRating(
        ResourceEntityInterface|int $resourceOrId,
        UserEntityInterface|int $userOrId,
        ?int $rating
    ): ?RatingsEntityInterface {
        if (null !== $rating && ($rating < 0 || $rating > 100)) {
            throw new \Exception('Rating value out of range');
        }

        $resource = $this->getDoctrineReference(ResourceEntityInterface::class, $resourceOrId);

        $ratingsRecordRepo = $this->entityManager->getRepository(FinnaRatingsRecordEntityInterface::class);
        $ratingsRecord = $ratingsRecordRepo->findBy(['recordId' => $resource->getRecordId()]);

        $terms = $parameters = [];
        if ($resource) {
            $terms[] = 'r.resource = :resource';
            $parameters['resource'] = $resource;
        }
        if ($ratingsRecord) {
            $terms[] = 'r IN (:ratingsRecord)';
            $parameters['ratingsRecord'] = array_map(fn ($r) => $r->getRating(), $ratingsRecord);
        }

        $dql = 'SELECT r '
            . 'FROM ' . RatingsEntityInterface::class . ' r '
            . 'WHERE r.user = :user '
            . 'AND (' . implode(' OR ', $terms) . ')';
        $user = $this->getDoctrineReference(UserEntityInterface::class, $userOrId);
        $parameters['user'] = $user;
        $query = $this->entityManager->createQuery($dql);
        $query->setParameters($parameters);
        $query->setMaxResults(1); // SHOULD be unique, but just in case...

        if ($existing = $query->getOneOrNullResult()) {
            if (null === $rating) {
                $this->entityManager->remove($existing);
            } else {
                $existing->setRating($rating);
                $this->persistEntity($existing);
            }
            try {
                $this->entityManager->flush();
            } catch (\Exception $e) {
                $this->logError('Rating update failed: ' . $e->getMessage());
                throw $e;
            }
            return $existing;
        }

        if (null === $rating) {
            return $existing;
        }

        $row = $this->createEntity()
            ->setResource($resource)
            ->setUser($user)
            ->setRating($rating)
            ->setCreated(new \DateTime());
        try {
            $this->persistEntity($row);
        } catch (\Exception $e) {
            $this->logError('Could not save rating: ' . $e->getMessage());
            return null;
        }
        return $row;
    }
}
