<?php

declare(strict_types=1);

namespace Domain\Scripts\Resources;

use App\Engine\Data\JournalResource;
use Domain\Scripts\Enums\ScriptRunEnding;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A run of a script as other code reads it.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class ScriptRunRecordResource extends JournalResource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $scriptId,
        #[Ulid]
        public readonly string $actorId,
        public readonly string $trigger,
        public readonly ScriptRunEnding $ending,
    ) {}
}
