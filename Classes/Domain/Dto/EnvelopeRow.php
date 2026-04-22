<?php

declare(strict_types=1);

namespace WapplerSystems\MessengerMonitor\Domain\Dto;

final class EnvelopeRow
{
    public function __construct(
        public readonly int $id,
        public readonly string $messageClass,
        public readonly string $queueName,
        public readonly \DateTimeImmutable $createdAt,
        public readonly \DateTimeImmutable $availableAt,
        public readonly ?\DateTimeImmutable $deliveredAt,
        public readonly string $status,
    ) {}
}
