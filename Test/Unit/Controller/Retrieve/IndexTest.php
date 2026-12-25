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

namespace MagePulse\Collector\Test\Unit\Controller\Retrieve;

use Magento\Framework\App\CacheInterface;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\ResultFactory;
use MagePulse\Collector\Controller\Retrieve\Index;
use MagePulse\Collector\Model\Collector;
use MagePulse\Collector\Model\ConfigProvider;
use MagePulse\Collector\Model\Encryptor;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class IndexTest extends TestCase
{
    private Collector $collector;
    private CacheInterface $cache;
    private LoggerInterface $logger;
    private array $data = [];
    private int $code = 0;
    private Index $controller;
    private string $license = 'license';
    private string $publicKey = 'public';

    protected function setUp(): void
    {
        $json = $this->createMock(Json::class);
        $json->method('setData')->willReturnCallback(function ($data) use ($json) {
            $this->data = $data;
            return $json;
        });
        $json->method('setHttpResponseCode')->willReturnCallback(function ($code) use ($json) {
            $this->code = $code;
            return $json;
        });
        $factory = $this->createMock(ResultFactory::class);
        $factory->method('create')->willReturn($json);

        $config = $this->createMock(ConfigProvider::class);
        $config->method('isEnabled')->willReturn(true);
        $config->method('isConfigured')->willReturn(true);
        $config->method('getSiteLicense')->willReturnCallback(fn () => $this->license);
        $config->method('getPublicKey')->willReturnCallback(fn () => $this->publicKey);

        $encryptor = $this->createMock(Encryptor::class);
        $encryptor->method('encrypt')->willReturn('cipher');

        $this->collector = $this->createMock(Collector::class);
        $this->cache = $this->createMock(CacheInterface::class);
        $this->logger = $this->createMock(LoggerInterface::class);
        $this->controller = new Index($factory, $config, $this->collector, $encryptor, $this->cache, $this->logger);
    }

    public function testThrowableReturnsJsonErrorWithClassNameOnly(): void
    {
        $this->collector->method('collect')->willThrowException(new \TypeError('/var/www/secret detail'));
        $this->logger->expects($this->once())->method('error');
        $this->cache->expects($this->never())->method('save');

        $this->controller->execute();

        $this->assertSame(500, $this->code);
        $this->assertSame(['error' => true, 'message' => \TypeError::class], $this->data);
    }

    public function testSuccessfulResponseIsCachedWithTagForFiveMinutes(): void
    {
        $this->collector->method('collect')->willReturn([]);
        $this->cache->expects($this->once())->method('save')->with(
            $this->stringContains('"encryptedData":"cipher"'),
            $this->stringStartsWith('magepulse_collector_response_'),
            [Index::CACHE_TAG],
            300
        );

        $this->controller->execute();

        $this->assertSame(200, $this->code);
        $this->assertSame('cipher', $this->data['encryptedData']);
    }

    public function testCachedResponseSkipsTheCollectors(): void
    {
        $this->cache->method('load')->willReturn('{"error":false,"encryptedData":"old","executionTime":1.5}');
        $this->collector->expects($this->never())->method('collect');

        $this->controller->execute();

        $this->assertSame(200, $this->code);
        $this->assertSame('old', $this->data['encryptedData']);
    }

    public function testCorruptCacheEntryIsTreatedAsAMiss(): void
    {
        $this->cache->method('load')->willReturnOnConsecutiveCalls('{"error":fal', '"text"', '[]');
        $this->collector->expects($this->exactly(3))->method('collect')->willReturn([]);
        $this->cache->expects($this->exactly(3))->method('save');

        for ($i = 0; $i < 3; $i++) {
            $this->controller->execute();

            $this->assertSame(200, $this->code);
            $this->assertSame('cipher', $this->data['encryptedData']);
        }
    }

    public function testCacheKeyChangesWithTheLicenceAndThePublicKey(): void
    {
        $keys = [];
        $this->cache->method('load')->willReturnCallback(function ($key) use (&$keys) {
            $keys[] = $key;
            return '{"encryptedData":"old"}';
        });

        $this->controller->execute();
        $this->license = 'other-license';
        $this->controller->execute();
        $this->license = 'license';
        $this->publicKey = 'other-public';
        $this->controller->execute();

        $this->assertCount(3, array_unique($keys));
    }
}
