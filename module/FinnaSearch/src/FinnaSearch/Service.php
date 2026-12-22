<?php

/**
 * Search service.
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
 * @package  Search
 * @author   Ere Maijala <ere.maijala@helsinki.fi>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org
 */

namespace FinnaSearch;

use Finna\Exception\TooSoonException;
use Laminas\EventManager\EventManagerInterface;
use Laminas\Mvc\Application;
use Laminas\Session\Container;
use Psr\Log\LoggerAwareInterface;
use VuFind\Controller\OaiController;
use VuFind\I18n\Translator\TranslatorAwareInterface;
use VuFind\I18n\Translator\TranslatorAwareTrait;
use VuFind\Log\LoggerAwareTrait;
use VuFindSearch\Command\CommandInterface;
use VuFindSearch\Command\RetrieveBatchCommand;
use VuFindSearch\Command\RetrieveCommand;
use VuFindSearch\Command\SearchCommand;
use VuFindSearch\Command\SimilarCommand;

/**
 * Search service.
 *
 * @category VuFind
 * @package  Search
 * @author   Ere Maijala <ere.maijala@helsinki.fi>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org
 */
class Service extends \VuFindSearch\Service implements LoggerAwareInterface, TranslatorAwareInterface
{
    use LoggerAwareTrait;
    use TranslatorAwareTrait;

    /**
     * Constructor.
     *
     * @param ?EventManagerInterface $events       Event manager (optional)
     * @param ?Container             $sessionState Session state container (optional)
     * @param array                  $config       VuFind configuration
     * @param ?Application           $application  Application
     *
     * @return void
     */
    public function __construct(
        ?EventManagerInterface $events = null,
        protected ?Container $sessionState = null,
        protected array $config = [],
        protected ?Application $application = null,
    ) {
        parent::__construct($events);
    }

    /**
     * Invoke a command.
     *
     * @param CommandInterface $command Command
     *
     * @return CommandInterface
     */
    public function invoke(CommandInterface $command)
    {
        $this->verifyCommandConditions($command);
        return parent::invoke($command);
    }

    /**
     * Verify conditions for running a command.
     *
     * @param CommandInterface $command Command
     *
     * @return void
     */
    public function verifyCommandConditions(CommandInterface $command): void
    {
        if (getenv('VUFIND_API_CALL')) {
            return;
        }
        if (!($sessionStartTime = $this->sessionState?->sessionStartTime)) {
            return;
        }
        if (
            !($command instanceof SearchCommand)
            && !($command instanceof SimilarCommand)
            && !($command instanceof RetrieveBatchCommand)
            && !($command instanceof RetrieveCommand)
        ) {
            return;
        }

        // Skip OAI-PMH:
        if ($this->application?->getMvcEvent()?->getTarget() instanceof OaiController) {
            return;
        }

        if ($minimumSessionAge = (int)($this->config['Search']['sessionMinimumAge'] ?? 0)) {
            $sessionAge = time() - $sessionStartTime;
            if ($sessionAge < $minimumSessionAge) {
                $this->logWarning('Command invoked too soon: ' . ($command::class));
                throw new TooSoonException(
                    $this->translate(
                        'interval_captcha_not_passed',
                        [
                            '%%delay%%' => max($minimumSessionAge - $sessionAge, 1),
                        ]
                    )
                );
            }
        }
    }
}
