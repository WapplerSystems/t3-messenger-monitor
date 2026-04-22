<?php

declare(strict_types=1);

namespace WapplerSystems\MessengerMonitor\Service;

use TYPO3\CMS\Core\Database\ConnectionPool;
use WapplerSystems\MessengerMonitor\Domain\Dto\EnvelopeRow;

final class EnvelopeReaderService
{
    public function __construct(
        private readonly ConnectionPool $connectionPool,
    ) {}

    /**
     * @return EnvelopeRow[]
     */
    public function listEnvelopes(string $queueName = '', string $status = '', int $limit = 50): array
    {
        $connection = $this->connectionPool->getConnectionForTable('sys_messenger_messages');
        $queryBuilder = $connection->createQueryBuilder();

        $queryBuilder
            ->select('id', 'body', 'queue_name', 'created_at', 'available_at', 'delivered_at')
            ->from('sys_messenger_messages')
            ->orderBy('created_at', 'DESC')
            ->setMaxResults($limit);

        if ($queueName !== '') {
            $queryBuilder->andWhere(
                $queryBuilder->expr()->eq('queue_name', $queryBuilder->createNamedParameter($queueName))
            );
        }

        if ($status === 'pending') {
            $queryBuilder->andWhere($queryBuilder->expr()->isNull('delivered_at'));
        } elseif ($status === 'processing') {
            $queryBuilder->andWhere($queryBuilder->expr()->isNotNull('delivered_at'));
        }

        $result = $queryBuilder->executeQuery();
        $rows = [];

        while ($row = $result->fetchAssociative()) {
            $messageClass = $this->extractMessageClass((string)$row['body']);
            $deliveredAt = $row['delivered_at'] ? new \DateTimeImmutable((string)$row['delivered_at']) : null;

            $rows[] = new EnvelopeRow(
                id: (int)$row['id'],
                messageClass: $messageClass,
                queueName: (string)$row['queue_name'],
                createdAt: new \DateTimeImmutable((string)$row['created_at']),
                availableAt: new \DateTimeImmutable((string)$row['available_at']),
                deliveredAt: $deliveredAt,
                status: $deliveredAt !== null ? 'processing' : 'pending',
            );
        }

        return $rows;
    }

    public function countByQueue(string $queueName): array
    {
        $connection = $this->connectionPool->getConnectionForTable('sys_messenger_messages');
        $queryBuilder = $connection->createQueryBuilder();

        $result = $queryBuilder
            ->addSelectLiteral('COUNT(*) AS total')
            ->addSelectLiteral('SUM(CASE WHEN delivered_at IS NULL THEN 1 ELSE 0 END) AS pending')
            ->addSelectLiteral('SUM(CASE WHEN delivered_at IS NOT NULL THEN 1 ELSE 0 END) AS processing')
            ->from('sys_messenger_messages')
            ->where($queryBuilder->expr()->eq('queue_name', $queryBuilder->createNamedParameter($queueName)))
            ->executeQuery()
            ->fetchAssociative();

        return [
            'total' => (int)($result['total'] ?? 0),
            'pending' => (int)($result['pending'] ?? 0),
            'processing' => (int)($result['processing'] ?? 0),
        ];
    }

    /**
     * Extract the message class name from the serialized PHP body.
     */
    private function extractMessageClass(string $body): string
    {
        // Body is PHP-serialized. Backslashes may be escaped.
        // Find all O:<len>:"<ClassName>" patterns and return the one that isn't Envelope.
        if (preg_match_all('/O:\d+:\\\\"([^"]+)\\\\"/', $body, $matches)) {
            foreach ($matches[1] as $class) {
                $class = str_replace('\\\\', '\\', $class);
                if (!str_contains($class, 'Envelope')) {
                    return $class;
                }
            }
        }
        // Fallback: unescaped serialization
        if (preg_match_all('/O:\d+:"([^"]+)"/', $body, $matches)) {
            foreach ($matches[1] as $class) {
                if (!str_contains($class, 'Envelope')) {
                    return $class;
                }
            }
        }

        return 'unknown';
    }
}
