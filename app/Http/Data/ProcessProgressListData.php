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
     */
    public function __construct(public readonly array $progress, public readonly array $memory) {}

    /**
     * The bars of the progress of each process, and the words of its memory.
     *
     * @param  array<string, ProcessProgress>  $progress
     * @param  array<string, ProcessMemory>  $memory
     * @return self
     */
    public static function ofProcesses(array $progress, array $memory): self
    {
        return new self(
            array_map(ProcessProgressData::ofProgress(...), $progress),
            array_map(ProcessMemoryData::ofMemory(...), $memory),
        );
    }
}
