<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Shell\Dto\ProcessProgress;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How far the processes on a page are, by the id of each; one that does not print it is left out.
 */
#[TypeScript]
final class ProcessProgressListData extends JournalData
{
    /**
     * @param  array<string, ProcessProgressData>  $progress
     */
    public function __construct(public readonly array $progress) {}

    /**
     * The bars of the progress of each process.
     *
     * @param  array<string, ProcessProgress>  $progress
     * @return self
     */
    public static function ofProgress(array $progress): self
    {
        return new self(array_map(ProcessProgressData::ofProgress(...), $progress));
    }
}
