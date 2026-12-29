<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One file of the source in the list of files.
 */
#[TypeScript]
final class SourceFileData extends JournalData
{
    public function __construct(
        public readonly string $path,
        public readonly string $size,
        public readonly string $href,
        public readonly bool $isShown,
    ) {}
}
