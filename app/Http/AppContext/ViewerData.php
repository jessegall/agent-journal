<?php

declare(strict_types=1);

namespace App\Http\AppContext;

use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Who looks at a page: a guest, or the signed-in owner with their id and name.
 */
#[TypeScript]
final class ViewerData extends Data
{
    public function __construct(
        public readonly string $type,
        #[Ulid]
        public readonly string $id,
        public readonly string $name,
        public readonly bool $canShare,
    ) {}
}
