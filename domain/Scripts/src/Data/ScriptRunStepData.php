<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use App\Engine\Data\JournalData;
use Domain\Scripts\Runs\ScriptStepAction;

/**
 * One step of a run: its number in the run, the line it stands on and what it did.
 */
final class ScriptRunStepData extends JournalData
{
    public function __construct(
        public readonly int $number,
        public readonly int $line,
        public readonly string $action,
    ) {}

    /**
     * The step at its number and line, with what the block gave there.
     */
    public static function at(int $number, int $line, mixed $given): self
    {
        return self::from(['number' => $number, 'line' => $line, 'action' => ScriptStepAction::of($given)]);
    }
}
