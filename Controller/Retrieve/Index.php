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

namespace MagePulse\Collector\Controller\Retrieve;

use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Exception\NotFoundException;
use MagePulse\Collector\Model\Collector;
use MagePulse\Collector\Model\CollectorPool;
use MagePulse\Collector\Model\ConfigProvider;
use MagePulse\Collector\Model\Encryptor;
use Psr\Log\LoggerInterface;
use SodiumException;

class Index implements HttpGetActionInterface
{
    public const CACHE_TAG = 'MAGEPULSE_COLLECTOR';

    private const CACHE_LIFETIME = 300;

    protected ResultFactory $resultFactory;
    protected ConfigProvider $configProvider;
    private Collector $collectorPool;
    private Encryptor $encryptor;
    private CacheInterface $cache;
    private LoggerInterface $logger;

    public function __construct(
        ResultFactory $resultFactory,
        ConfigProvider $configProvider,
        Collector $collectorPool,
        Encryptor $encryptor,
        CacheInterface $cache,
        LoggerInterface $logger
    ) {
        $this->resultFactory = $resultFactory;
        $this->configProvider = $configProvider;
        $this->collectorPool = $collectorPool;
        $this->encryptor = $encryptor;
        $this->cache = $cache;
        $this->logger = $logger;
    }

    /**
     * Execute action based on request and return result
     * @throws NotFoundException
     * @throws SodiumException
     */
    public function execute()
    {
        // Check if the module is enabled
        if ($this->configProvider->isEnabled() === false) {
            $resultForward = $this->resultFactory->create(ResultFactory::TYPE_FORWARD);
            $resultForward->forward('noroute');
            return $resultForward;
        }

        $result = $this->resultFactory->create(ResultFactory::TYPE_JSON);

        if (!$this->configProvider->isConfigured()) {
            $result->setData(['error' => true, 'message' => 'Collector configuration is incomplete. Please check your MagePulse settings.']);
            $result->setHttpResponseCode(500);
            return $result;
        }

        try {
            // The endpoint is anonymous, so the collectors run at most once per lifetime. The keys are
            // part of the id, so a changed licence never serves data encrypted for the old one.
            // shortcut: concurrent hits on a cold cache all collect; add a lock if that shows up.
            $cacheKey = 'magepulse_collector_response_' . hash(
                'sha256',
                $this->configProvider->getSiteLicense() . '|' . $this->configProvider->getPublicKey()
            );
            $cached = $this->cache->load($cacheKey);
            $hit = $cached ? json_decode($cached, true) : null;
            // An unreadable entry is a miss: it gets collected again and overwritten.
            if (isset($hit['encryptedData'])) {
                $result->setData($hit);
                $result->setHttpResponseCode(200);
                return $result;
            }

            $time_start = microtime(true);
            $data = $this->collectorPool->collect(CollectorPool::DEFAULT_SERVICE_GROUP);
            $time_end = microtime(true);
            $response = [
                'error' => false,
                'encryptedData' => $this->encryptor->encrypt(json_encode($data, JSON_THROW_ON_ERROR)),
                'executionTime' => $time_end - $time_start,
            ];
            $this->cache->save(json_encode($response), $cacheKey, [self::CACHE_TAG], self::CACHE_LIFETIME);
            $result->setData($response);
            $result->setHttpResponseCode(200);
        } catch (\JsonException $e) {
            $result->setData(['error' => true, 'message' => 'Failed to serialise collector data.']);
            $result->setHttpResponseCode(500);
        } catch (SodiumException $e) {
            $result->setData(['error' => true, 'message' => $e->getMessage()]);
            $result->setHttpResponseCode(500);
        } catch (\Throwable $e) {
            $this->logger->error('MagePulse collector request failed: ' . $e->getMessage(), ['exception' => $e]);
            // Class name only: the caller is anonymous and messages can carry paths or query details.
            $result->setData(['error' => true, 'message' => get_class($e)]);
            $result->setHttpResponseCode(500);
        }

        return $result;
    }
}
