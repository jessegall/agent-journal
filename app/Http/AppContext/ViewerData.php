<?php

declare(strict_types=1);

namespace App\Http\AppContext;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Who looks at a page: a guest, or the signed-in owner or member with their id and name.
 */
#[TypeScript]
final class ViewerData extends JournalData
{
    public function __construct(
        public readonly string $type,
        #[Ulid]
        public readonly string $id,
        public readonly string $name,
        public readonly bool $canShare,
    ) {}
}
