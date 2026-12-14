<?php

declare(strict_types=1);

namespace Domain\Scripts\Resources;

use App\Engine\Data\JournalResource;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A step of a run of a script as other code reads it.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class ScriptRunStepResource extends JournalResource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $runId,
        public readonly int $number,
        public readonly int $line,
        public readonly string $action,
    ) {}
}
