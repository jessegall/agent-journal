<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A process open beside the list of processes: its line, its command and the end of what it printed.
 */
#[TypeScript]
final class ProcessOutputData extends JournalData
{
    /**
     * @param  ProcessItemData  $process
     * @param  string  $command
     * @param  Option<string>  $output  none while it printed nothing
     * @param  string  $emptyText
     */
    public function __construct(
        public readonly ProcessItemData $process,
        public readonly string $command,
        public readonly Option $output,
        public readonly string $emptyText,
    ) {}
}
