<?php

declare(strict_types=1);

namespace App\Http\Dialogs\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The last lines the last or running update printed.
 */
#[TypeScript]
final class UpdateLogData extends JournalData
{
    /**
     * @param  list<string>  $lines  none when no update kept a log
     * @param  int  $before  how many lines of the log stand above these
     */
    public function __construct(
        public readonly array $lines,
        public readonly int $before,
    ) {}
}
