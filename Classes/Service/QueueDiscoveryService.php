<?php

declare(strict_types=1);

namespace WapplerSystems\MessengerMonitor\Service;

use TYPO3\CMS\Core\Database\ConnectionPool;
use WapplerSystems\MessengerMonitor\Domain\Dto\QueueInfo;

final class QueueDiscoveryService
{
    public function __construct(
        private readonly ConnectionPool $connectionPool,
    ) {}

    /**
     * Discover all queues from the sys_messenger_messages table.
     *
     * @return QueueInfo[] keyed by queue name
     */
    public function discoverQueues(): array
    {
        $connection = $this->connectionPool->getConnectionForTable('sys_messenger_messages');
        $queryBuilder = $connection->createQueryBuilder();

        $result = $queryBuilder
            ->select('queue_name')
            ->addSelectLiteral('COUNT(*) AS total')
            ->addSelectLiteral('SUM(CASE WHEN delivered_at IS NULL THEN 1 ELSE 0 END) AS pending')
            ->addSelectLiteral('SUM(CASE WHEN delivered_at IS NOT NULL THEN 1 ELSE 0 END) AS processing')
            ->from('sys_messenger_messages')
            ->groupBy('queue_name')
            ->orderBy('queue_name')
            ->executeQuery();

        $queues = [];
        while ($row = $result->fetchAssociative()) {
            $name = (string)$row['queue_name'];
            $queues[$name] = new QueueInfo(
                name: $name,
                total: (int)$row['total'],
                pending: (int)$row['pending'],
                processing: (int)$row['processing'],
            );
        }

        return $queues;
    }
}
