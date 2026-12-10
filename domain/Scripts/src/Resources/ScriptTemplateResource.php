<?php

declare(strict_types=1);

namespace Domain\Scripts\Resources;

use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * @deprecated
 */
#[TypeScript]
final class ScriptTemplateResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $name,
        public readonly string $description,
    ) {}

}
