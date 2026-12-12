<?php

declare(strict_types=1);

namespace Domain\Scripts\Resources;

use App\Engine\Data\JournalResource;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A saved revision of a script as other code reads it.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class ScriptRevisionResource extends JournalResource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $scriptId,
        public readonly int $number,
        public readonly string $source,
    ) {}
}
