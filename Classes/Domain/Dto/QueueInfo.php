<?php

declare(strict_types=1);

namespace WapplerSystems\MessengerMonitor\Domain\Dto;

final class QueueInfo
{
    public function __construct(
        public readonly string $name,
        public readonly int $total,
        public readonly int $pending,
        public readonly int $processing,
    ) {}
}
