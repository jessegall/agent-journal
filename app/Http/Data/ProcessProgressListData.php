<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Shell\Dto\ProcessMemory;
use App\Engine\Shell\Dto\ProcessProgress;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How far the processes on a page are and the memory they hold, by the id of each; what nobody knows is left out.
 */
#[TypeScript]
final class ProcessProgressListData extends JournalData
{
    /**
     * @param  array<string, ProcessProgressData>  $progress
     * @param  array<string, ProcessMemoryData>  $memory
     * @param  array<string, string>  $lines  what those whose card is open printed last
     */
    public function __construct(
        public readonly array $progress,
        public readonly array $memory,
        public readonly array $lines,
    ) {}

    /**
     * The bars of the progress of each process, the words of its memory and the lines of those that are open.
     *
     * @param  array<string, ProcessProgress>  $progress
     * @param  array<string, ProcessMemory>  $memory
     * @param  array<string, string>  $lines
     * @return self
     */
    public static function ofProcesses(array $progress, array $memory, array $lines): self
    {
        return new self(
            array_map(ProcessProgressData::ofProgress(...), $progress),
            array_map(ProcessMemoryData::ofMemory(...), $memory),
            $lines,
        );
    }
}
