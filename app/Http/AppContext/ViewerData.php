<?php

declare(strict_types=1);

namespace App\Http\AppContext;

use App\Engine\Data\JournalData;
use App\Http\AppContext\Enums\ViewerType;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The signed-in owner or member who looks at a page.
 */
#[TypeScript]
final class ViewerData extends JournalData
{
    public function __construct(
        public readonly ViewerType $type,
        #[Ulid]
        public readonly string $id,
        public readonly string $name,
        public readonly bool $canShare,
    ) {}
}
