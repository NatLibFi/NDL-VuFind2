<?php

/**
 * Record Helper Test Class.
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
 * @package  Tests
 * @author   Juha Luoma <juha.luoma@helsinki.fi>
 * @license  https://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development:testing:unit_tests Wiki
 */

namespace FinnaTest\View\Helper\Root;

use Finna\Form\Form;
use Finna\RecordTab\TabManager;
use Finna\Search\Solr\AuthorityHelper;
use Finna\Service\UserPreferenceService;
use Finna\View\Helper\Root\Record;
use Finna\View\Helper\Root\RecordImage;
use Finna\View\Helper\Root\RecordLinker;
use Finna\View\Helper\Root\TruncateUrl;
use Laminas\View\Renderer\PhpRenderer;
use PHPUnit\Framework\MockObject\MockObject;
use VuFind\Config\Config;
use VuFind\Record\Loader;
use VuFind\RecordDriver\DefaultRecord;
use VuFind\Tags\TagsService;
use VuFind\View\Helper\Root\Context;
use VuFind\View\Helper\Root\OpenUrl;
use VuFind\View\Helper\Root\Url;
use VuFindTest\Feature\FixtureTrait;

/**
 * Record Helper Test Class.
 *
 * @category VuFind
 * @package  Tests
 * @author   Juha Luoma <juha.luoma@helsinki.fi>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development:testing:unit_tests Wiki
 */
class RecordTest extends \PHPUnit\Framework\TestCase
{
    use FixtureTrait;

    /**
     * Test getLinkDetailsExtended function.
     *
     * @return void
     */
    public function testGetLinkDetailsExtended(): void
    {
        $testFixture = $this->getJsonFixture('helpers/record/' . __FUNCTION__ . '_data.json', 'Finna');
        $expectedData = $this->getJsonFixture('helpers/record/' . __FUNCTION__ . '_expected.json', 'Finna');
        foreach ($testFixture as $message => $testData) {
            $testData['onlineURLs'] = array_map(
                fn ($url) => json_encode($url),
                $testData['onlineURLs']
            );
            $driver = $this->getDriver(
                $testData['onlineURLs'],
                $testData['mergedData'],
                $testData['iiifManifests'],
                $testData['accessRestrictions'] ?? [],
                $testData['images'] ?? [],
            );
            $recordHelper = $this->getRecordHelper(
                true,
                $testData['urls'],
                $testData['images'] ?? [],
                $testData['config'] ?? [
                    'Content' => [
                        'enableImagePopupZoom' => false,
                        'zoomFormats' => ['marc'],
                    ],
                ],
            );
            $expected = $expectedData[$message];
            $message = "getLinkDetails: $message";

            $linkDetails = ($recordHelper)($driver)->getLinkDetailsExtended();
            $this->assertEquals($expected, $linkDetails, $message);
        }
    }

    /**
     * Get mocked driver object.
     *
     * @param array $onlineURLs         Response for function getOnlineURLs
     * @param array $mergedData         Response for function getMergedRecordData
     * @param array $iiifManifests      Response for function getIiifManifests
     * @param array $accessRestrictions Response for function getAccessRestrictionsForLinks
     * @param array $images             Response for function getAllImages
     *
     * @return MockObject
     */
    protected function getDriver(
        array $onlineURLs,
        array $mergedData,
        array $iiifManifests,
        array $accessRestrictions,
        array $images,
    ): MockObject {
        $tryMethodMap = [
            ['getOnlineURLs', [], [], $onlineURLs],
            ['getMergedRecordData', [], [], $mergedData],
            ['getIiifManifests', [], [], $iiifManifests],
            ['getAccessRestrictionsForLinks', $accessRestrictions],
            ['getRecordFormat', 'lido'],
            ['getFormats', ['0/Image/']],
            ['getAllImages', [true], $images],
            ['getAllImages', [false], $images],
        ];
        $driver = $this->createMock(DefaultRecord::class);
        $driver->method('tryMethod')->willReturnMap($tryMethodMap);
        $driver->method('getUniqueID')->willReturn('unique.123');
        return $driver;
    }

    /**
     * Get record helper object.
     *
     * @param bool  $openUrlActive  Is the openUrl active?
     * @param array $getLinkDetails Result for Record helpers function getLinkDetails
     * @param array $images         Result for Record Image helpers function getAllImagesAsCoverLinks
     * @param array $config         Main configuration
     *
     * @return MockObject
     */
    protected function getRecordHelper(
        bool $openUrlActive = true,
        array $getLinkDetails = [],
        array $images = [],
        array $config = [],
    ): MockObject {
        $recordImageHelper = $this->createPartialMock(RecordImage::class, ['__invoke', 'getAllImagesAsCoverLinks']);
        $recordImageHelper->method('getAllImagesAsCoverLinks')->willReturn($images);

        $openURLPlugin = $this->createPartialMock(OpenUrl::class, ['__invoke', 'isActive']);
        $openURLPlugin->method('isActive')->willReturn($openUrlActive);
        $openURLPlugin->expects($this->once())->method('__invoke')->willReturn($openURLPlugin);

        $contextHelper = $this->createPartialMock(Context::class, ['__invoke']);

        $truncateUrlPlugin = new TruncateUrl();

        $recordLinkerPlugin = $this->createPartialMock(RecordLinker::class, ['getGeneratedIiifManifestUrl']);
        $recordLinkerPlugin->method('getGeneratedIiifManifestUrl')->willReturnCallback(
            function ($driver): string {
                return 'https://IIIFManifest-' . $driver->getUniqueID();
            }
        );

        $urlPlugin = $this->createPartialMock(Url::class, ['__invoke']);
        $urlPlugin->method('__invoke')->willReturnCallback(
            function ($name, $params, $options) {
                return 'http://record-downloadfile?' . http_build_query($options['query']);
            }
        );
        $pluginMap = [
            ['openUrl', $openURLPlugin],
            ['truncateUrl', $truncateUrlPlugin],
            ['recordLinker', $recordLinkerPlugin],
            ['context', $contextHelper],
            ['url', $urlPlugin],
        ];
        $viewMock = $this->createMock(PhpRenderer::class);
        $viewMock->method('plugin')->willReturnMap($pluginMap);
        $config = new Config($config);

        $recordHelper = $this->getMockBuilder(Record::class)
            ->setConstructorArgs([
                $this->createMock(TagsService::class),
                $config,
                $this->createMock(Loader::class),
                $recordImageHelper,
                $this->createMock(AuthorityHelper::class),
                $urlPlugin,
                $recordLinkerPlugin,
                $this->createMock(TabManager::class),
                $this->createMock(Form::class),
                $this->createMock(UserPreferenceService::class),
                function (): void {
                },
            ])->onlyMethods(['getLinkDetails', 'getView'])->getMock();

        $recordHelper->method('getLinkDetails')->willReturn($getLinkDetails);
        $recordHelper->method('getView')->willReturn($viewMock);
        return $recordHelper;
    }
}
