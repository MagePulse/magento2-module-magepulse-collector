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

namespace MagePulse\Collector\Model;

use Magento\Framework\Exception\NotFoundException;
use Psr\Log\LoggerInterface;

class Collector
{
    /**
     * The backend cannot take a payload without these: it errors without "system", and reads
     * a missing "modules" as every module having been removed.
     */
    private const REQUIRED = ['system', 'modules'];

    private CollectorPool $collectorPool;
    private LoggerInterface $logger;

    public function __construct(CollectorPool $collectorPool, LoggerInterface $logger)
    {
        $this->collectorPool = $collectorPool;
        $this->logger = $logger;
    }

    /**
     * Get the collector group data
     *
     * @param string $groupName
     * @return array
     * @throws NotFoundException
     * @throws \Throwable when a required collector fails
     */
    public function collect(string $groupName): array
    {
        $data = [];
        $collectors = $this->collectorPool->retrieve($groupName);
        foreach ($collectors as $collectorName => $collector) {
            try {
                $result = $collector->getData();
                // Unencodable data (e.g. bad UTF-8) would otherwise fail the whole payload later.
                json_encode($result, JSON_THROW_ON_ERROR);
                $data[$collectorName] = $result;
            } catch (\Throwable $e) {
                $this->logger->error(
                    sprintf('MagePulse collector "%s" failed: %s', $collectorName, $e->getMessage()),
                    ['exception' => $e]
                );
                if (in_array($collectorName, self::REQUIRED, true)) {
                    throw $e;
                }
                // The key is left out, not replaced: the backend expects each key's own shape or nothing.
                // Class name only, as messages can carry paths or query details.
                $data['collector_errors'][$collectorName] = get_class($e);
            }
        }

        return $data;
    }
}
