<?php

declare(strict_types=1);

namespace App\Engine\Dispatching\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use App\Engine\Dispatching\Enums\EngineMode;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * The engine of an installation, as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class EngineOwnerResource extends JournalResource
{
    public function __construct(
        public readonly string $id,
        public readonly string $installation,
        public readonly string $instance,
        public readonly int $generation,
        public readonly int $round,
        public readonly EngineMode $mode,
        public readonly CarbonImmutable $progressedAt,
    ) {}
}
