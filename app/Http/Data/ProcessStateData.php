<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Shell\Dto\ProcessObservation;
use App\Engine\Shell\Enums\ProcessStage;
use App\Http\Enums\StateTone;
use Carbon\CarbonInterface;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How far a process is: its words in their tone, with :time in them where the page writes how long it runs or ran.
 */
#[TypeScript]
final class ProcessStateData extends JournalData
{
    /**
     * @param  string  $words
     * @param  StateTone  $tone
     * @param  Option<string>  $runningSince  when it started, for one that runs
     * @param  Option<int>  $elapsedMs  how long it ran, for one that ended by itself
     * @param  Option<int>  $percentage  how far one that runs is with its work, when it prints that
     */
    public function __construct(
        public readonly string $words,
        public readonly StateTone $tone,
        public readonly Option $runningSince = new None(),
        public readonly Option $elapsedMs = new None(),
        public readonly Option $percentage = new None(),
    ) {}

    /**
     * The state of the process as it stands now.
     */
    public static function ofObservation(ProcessObservation $observation, CarbonInterface $now): self
    {
        $words = $observation->statusLabel($now);

        return match ($observation->stage()) {
            ProcessStage::Queued => new self($words, StateTone::Waiting),
            ProcessStage::Starting, ProcessStage::Stopping => new self($words, StateTone::Busy),
            ProcessStage::Running => self::ofRunning($observation),
            ProcessStage::Stopped => new self($words, StateTone::Warn),
            ProcessStage::Finished => $observation->process->exitCode
                ->map(static fn (int $code): self => self::ofEnded($code, $observation->elapsedMs($now)))
                ->getOrElse(new self($words, StateTone::Quiet)),
        };
    }

    /**
     * The state of a process that runs, whose time the page counts on.
     */
    private static function ofRunning(ProcessObservation $observation): self
    {
        $words = __('core.engine.shell.process_observation.running');

        return new self(
            $words,
            StateTone::Busy,
            $observation->process->startedAt,
            percentage: $observation->percentage,
        );
    }

    /**
     * The state of a process that ended with the exit code.
     */
    private static function ofEnded(int $exitCode, int $elapsedMs): self
    {
        $ran = new Some($elapsedMs);

        if ($exitCode === 0) {
            return new self(__('core.process.states.passed'), StateTone::Good, elapsedMs: $ran);
        }

        $words = __('core.process.states.failed', ['code' => $exitCode]);

        return new self($words, StateTone::Danger, elapsedMs: $ran);
    }
}
