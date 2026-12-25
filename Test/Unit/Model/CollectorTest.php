<?php
/*
 * MagePulse
 *
 * NOTICE OF LICENSE
 *
 * This source file is subject to the MagePulse Proprietary EULA
 * that is bundled with this package in the file LICENSE.
 * It is also available through the world-wide-web at this URL:
 * https://magepulse.com/legal/magento-license/
 *
 * @category    MagePulse
 * @package     MagePulse_Collector
 * @copyright   Copyright (c) MagePulse (https://magepulse.com)
 * @license     https://magepulse.com/legal/magento-license/  MagePulse Proprietary EULA
 *
 */

declare(strict_types=1);

namespace MagePulse\Collector\Test\Unit\Model;

use Magento\Framework\Exception\NotFoundException;
use MagePulse\Collector\Model\Collector;
use MagePulse\Collector\Model\CollectorPool;
use MagePulse\Collector\Model\Collectors\CollectorInterface;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class CollectorTest extends TestCase
{
    private CollectorPool $collectorPool;
    private LoggerInterface $logger;
    private Collector $collector;

    protected function setUp(): void
    {
        $this->collectorPool = $this->createMock(CollectorPool::class);
        $this->logger = $this->createMock(LoggerInterface::class);
        $this->collector = new Collector($this->collectorPool, $this->logger);
    }

    public function testCollectAggregatesDataFromAllCollectorsInGroup(): void
    {
        $collectorA = $this->createMock(CollectorInterface::class);
        $collectorA->method('getData')->willReturn(['key' => 'valueA']);

        $collectorB = $this->createMock(CollectorInterface::class);
        $collectorB->method('getData')->willReturn(['key' => 'valueB']);

        $this->collectorPool->method('retrieve')
            ->with('mainGroup')
            ->willReturn(['collectorA' => $collectorA, 'collectorB' => $collectorB]);

        $result = $this->collector->collect('mainGroup');

        $this->assertSame(['key' => 'valueA'], $result['collectorA']);
        $this->assertSame(['key' => 'valueB'], $result['collectorB']);
    }

    public function testCollectReturnsEmptyArrayForGroupWithNoCollectors(): void
    {
        $this->collectorPool->method('retrieve')
            ->with('emptyGroup')
            ->willReturn([]);

        $result = $this->collector->collect('emptyGroup');

        $this->assertSame([], $result);
    }

    public function testCollectUsesCollectorNameAsKey(): void
    {
        $collectorA = $this->createMock(CollectorInterface::class);
        $collectorA->method('getData')->willReturn(['foo' => 'bar']);

        $this->collectorPool->method('retrieve')
            ->willReturn(['myCollector' => $collectorA]);

        $result = $this->collector->collect('mainGroup');

        $this->assertArrayHasKey('myCollector', $result);
    }

    public function testCollectPropagatesNotFoundExceptionFromPool(): void
    {
        $this->collectorPool->method('retrieve')
            ->willThrowException(new NotFoundException(__('Collector pool missing does not exist')));

        $this->expectException(NotFoundException::class);

        $this->collector->collect('missing');
    }

    public function testFailingCollectorIsOmittedMarkedAndLogged(): void
    {
        $broken = $this->createMock(CollectorInterface::class);
        $broken->method('getData')->willThrowException(new \TypeError('boom'));

        $unencodable = $this->createMock(CollectorInterface::class);
        $unencodable->method('getData')->willReturn(['key' => "\xB1"]);

        $working = $this->createMock(CollectorInterface::class);
        $working->method('getData')->willReturn(['key' => 'value']);

        $this->collectorPool->method('retrieve')
            ->willReturn(['security' => $broken, 'cache' => $unencodable, 'admin' => $working]);
        $this->logger->expects($this->exactly(2))->method('error');

        $this->assertSame(
            [
                'collector_errors' => ['security' => \TypeError::class, 'cache' => \JsonException::class],
                'admin' => ['key' => 'value'],
            ],
            $this->collector->collect('mainGroup')
        );
    }

    public function testFailingRequiredCollectorFailsTheRequest(): void
    {
        foreach (['system', 'modules'] as $name) {
            $broken = $this->createMock(CollectorInterface::class);
            $broken->method('getData')->willThrowException(new \RuntimeException($name));
            $pool = $this->createMock(CollectorPool::class);
            $pool->method('retrieve')->willReturn([$name => $broken]);

            try {
                (new Collector($pool, $this->logger))->collect('mainGroup');
                $this->fail('Expected the failure of "' . $name . '" to propagate');
            } catch (\RuntimeException $e) {
                $this->assertSame($name, $e->getMessage());
            }
        }
    }

    public function testCollectCallsGetDataOnEachCollector(): void
    {
        $collectorA = $this->createMock(CollectorInterface::class);
        $collectorA->expects($this->once())->method('getData')->willReturn([]);

        $collectorB = $this->createMock(CollectorInterface::class);
        $collectorB->expects($this->once())->method('getData')->willReturn([]);

        $this->collectorPool->method('retrieve')
            ->willReturn(['a' => $collectorA, 'b' => $collectorB]);

        $this->collector->collect('mainGroup');
    }
}
