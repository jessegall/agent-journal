<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One file an agent would get differently after publishing: where it goes, its path, whether it is new, changed or gone
 * and its size.
 */
#[TypeScript]
final class PublishedFileChangeData extends JournalData
{
    public function __construct(
        public readonly string $key,
        public readonly string $path,
        public readonly string $change,
        public readonly string $size,
    ) {}
}
