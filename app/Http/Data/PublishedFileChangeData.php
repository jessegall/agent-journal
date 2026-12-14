<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One file an agent would get differently after publishing: its path, whether it is new, changed or gone, its size and
 * the lines that change.
 */
#[TypeScript]
final class PublishedFileChangeData extends JournalData
{
    public function __construct(
        public readonly string $path,
        public readonly string $change,
        public readonly string $size,
        public readonly string $lines,
    ) {}
}
