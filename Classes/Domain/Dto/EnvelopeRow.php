<?php

declare(strict_types=1);

namespace WapplerSystems\MessengerMonitor\Domain\Dto;

final class EnvelopeRow
{
    public function __construct(
        public readonly string $messageClass,
        public readonly ?string $transportMessageId,
        public readonly ?\DateTimeImmutable $createdAt,
        public readonly ?\DateTimeImmutable $availableAt,
        public readonly ?\DateTimeImmutable $failedAt,
        public readonly ?string $errorMessage,
    ) {}
}
