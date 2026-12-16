<?php

declare(strict_types=1);

namespace Tests\Fixtures\DomainRecordIds\Domain\Zebras;

final class MoveZebraCommand
{
    public function __construct(
        public readonly string $zebraId,
        public readonly string $herdId,
        public readonly string $stableId,
        public readonly string $barnId,
        public readonly string $paddockId,
    ) {}
}
