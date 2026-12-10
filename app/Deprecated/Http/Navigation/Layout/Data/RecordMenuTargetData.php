<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Navigation\Layout\Data;

use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The record a context menu is asked for: the menu's full key, the record's type and its id.
 *
 * @deprecated
 */
#[TypeScript]
final class RecordMenuTargetData extends Data
{
    public function __construct(
        #[Max(96)]
        public readonly string $key,
        #[Max(96)]
        public readonly string $type,
        #[Ulid]
        public readonly string $id,
    ) {}
}
