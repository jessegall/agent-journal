<?php

declare(strict_types=1);

namespace Domain\Documents\Resources;

use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One entry of the library: its type, a document or a report, and the record's id.
 */
#[TypeScript]
final class LibraryEntryResource extends Resource
{
    public function __construct(
        public readonly string $type,
        #[Ulid]
        public readonly string $id,
    ) {}
}
