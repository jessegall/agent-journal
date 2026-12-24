<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Shell\Dto\ProcessProgress;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How far a running process is, for its bar: the percentage of the step it is on, and which step that is.
 */
#[TypeScript]
final class ProcessProgressData extends JournalData
{
    /**
     * @param  int  $percentage
     * @param  int  $step  1 for the first step, also for a process that has only one
     */
    public function __construct(public readonly int $percentage, public readonly int $step) {}

    /**
     * The bar of the progress.
     */
    public static function ofProgress(ProcessProgress $progress): self
    {
        return new self($progress->percentage, $progress->step);
    }
}
