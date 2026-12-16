<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Resources;

use App\Engine\Data\JournalResource;
use App\Engine\Sessions\Enums\ProgramImageState;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A built image of the inventory, as the server reads it; never sent to a page.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class ProgramImageResource extends JournalResource
{
    public function __construct(
        public readonly string $id,
        public readonly string $contentKey,
        public readonly string $privateTag,
        public readonly int $generation,
        public readonly ProgramImageState $state,
    ) {}
}
