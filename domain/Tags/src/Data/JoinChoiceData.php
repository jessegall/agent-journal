<?php

declare(strict_types=1);

namespace Domain\Tags\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A tag another one can be joined into, with how many records the viewer finds with it now and after that.
 */
#[TypeScript]
final class JoinChoiceData extends JournalData
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $name,
        public readonly string $key,
        public readonly int $count,
        public readonly int $joinedCount,
        public readonly string $joinHref,
    ) {}
}
