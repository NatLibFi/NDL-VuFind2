<?php

/**
 * SearchController test class.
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
 * @author   soroush5 <soroush5@users.noreply.github.com>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development:testing:unit_tests Wiki
 */

namespace FinnaTest\Controller;

use Finna\Controller\SearchController;
use Generator;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * SearchController test class.
 *
 * @category VuFind
 * @package  Tests
 * @author   soroush5 <soroush5@users.noreply.github.com>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development:testing:unit_tests Wiki
 */
class SearchControllerTest extends \PHPUnit\Framework\TestCase
{
    /**
     * Data provider for testDateRangeFieldValues.
     *
     * @return Generator
     */
    public static function dateRangeFieldValuesProvider(): Generator
    {
        yield 'both years' => [['from' => '1900', 'to' => '1950'], ['1900', '1950']];
        yield 'only start year' => [['from' => '1900', 'to' => '*'], ['1900', null]];
        yield 'only end year' => [['from' => '*', 'to' => '1950'], [null, '1950']];
        yield 'negative start year' => [['from' => '-500', 'to' => '*'], ['-500', null]];
        yield 'year zero' => [['from' => '0', 'to' => '100'], ['0', '100']];
    }

    /**
     * Test that an open end of a saved date range gives an empty year field
     * when editing an advanced search.
     *
     * @param array $filter   Parsed date range filter
     * @param array $expected Expected [from, to] field values
     *
     * @return void
     */
    #[DataProvider('dateRangeFieldValuesProvider')]
    public function testDateRangeFieldValues(array $filter, array $expected): void
    {
        $controller = $this->getMockBuilder(SearchController::class)
            ->disableOriginalConstructor()
            ->onlyMethods([])
            ->getMock();
        $method = new \ReflectionMethod($controller, 'getDateRangeFieldValues');
        $filter['type'] = 'overlap';
        $this->assertSame($expected, $method->invoke($controller, $filter));
    }
}
