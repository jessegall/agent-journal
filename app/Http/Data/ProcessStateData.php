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
     * @param  Option<string>  $runningSince  the moment its time counts from, for one that runs
     * @param  Option<int>  $elapsedMs  how long it ran, for one that ended by itself
     * @param  Option<ProcessProgressData>  $progress  how far one that runs is with its work, when it prints that
     */
    public function __construct(
        public readonly string $words,
        public readonly StateTone $tone,
        public readonly Option $runningSince = new None(),
        public readonly Option $elapsedMs = new None(),
        public readonly Option $progress = new None(),
    ) {}

    /**
     * The state of the process as it stands now.
     */
    public static function ofObservation(ProcessObservation $observation, CarbonInterface $now): self
    {
        $words = $observation->statusLabel($now);

        return match ($observation->stage()) {
            ProcessStage::Queued => new self($observation->rowLabel(), StateTone::Waiting),
            ProcessStage::Waiting => new self($words, StateTone::Waiting),
            ProcessStage::Starting, ProcessStage::Stopping => new self($words, StateTone::Busy),
            ProcessStage::Running => self::ofRunning($observation),
            ProcessStage::Stopped => self::ofStopped($observation, $words),
            ProcessStage::Finished => $observation->process->exitCode
                ->map(self::ofEnded($observation, ?, $now))
                ->getOrElse(new self($words, StateTone::Quiet)),
        };
    }

    /**
     * The state of a process that runs, whose time the page counts on.
     */
    private static function ofRunning(ProcessObservation $observation): self
    {
        return new self(
            __('core.engine.shell.process_observation.running'),
            StateTone::Busy,
            $observation->process->countsFrom(),
            progress: $observation->progress->map(ProcessProgressData::ofProgress(...)),
        );
    }

    /**
     * The state of a process that was stopped, in the words that say why, or how far it was when nobody knows why.
     */
    private static function ofStopped(ProcessObservation $observation, string $words): self
    {
        $isExplained = $observation->process->isStopExplained();

        $shown = $observation->lastPercentage()
            ->filter(static fn (): bool => ! $isExplained)
            ->map(static fn (int $percentage): string => __('core.process.states.stopped_at', [
                'percentage' => $percentage,
            ]))
            ->getOrElse($words);

        return new self($shown, StateTone::Warn);
    }

    /**
     * The state of a process that ended with the exit code.
     */
    private static function ofEnded(ProcessObservation $observation, int $exitCode, CarbonInterface $now): self
    {
        $ran = new Some($observation->elapsedMs($now));

        if ($exitCode === 0) {
            return new self(__('core.process.states.passed'), StateTone::Good, elapsedMs: $ran);
        }

        $words = $observation->lastPercentage()
            ->map(static fn (int $percentage): string => __('core.process.states.failed_at', [
                'percentage' => $percentage,
                'code' => $exitCode,
            ]))
            ->getOrElse(__('core.process.states.failed', ['code' => $exitCode]));

        return new self($words, StateTone::Danger, elapsedMs: $ran);
    }
}
