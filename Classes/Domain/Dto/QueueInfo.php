<?php

declare(strict_types=1);

namespace WapplerSystems\MessengerMonitor\Domain\Dto;

final class QueueInfo
{
    public function __construct(
        public readonly string $name,
        public readonly string $type,
        public readonly bool $listable,
        public readonly bool $countable,
        public readonly bool $isFailureTransport,
        public readonly ?string $dsnRedacted = null,
    ) {}
}
