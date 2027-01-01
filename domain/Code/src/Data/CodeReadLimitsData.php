<?php

declare(strict_types=1);

namespace Domain\Code\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How many folders and files one request of an editor may ask for.
 */
#[TypeScript]
final class CodeReadLimitsData extends JournalData
{
    public function __construct(
        public readonly int $mostFolders,
        public readonly int $mostFiles,
    ) {}
}
