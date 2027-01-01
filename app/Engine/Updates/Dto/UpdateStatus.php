<?php

declare(strict_types=1);

namespace App\Engine\Updates\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Updates\Enums\ExtensionStep;
use App\Engine\Updates\Enums\UpdateBarStatus;
use App\Engine\Updates\Enums\UpdateResult;
use App\Engine\Updates\Enums\UpdateStep;
use App\Engine\Updates\Enums\VersionStatus;
use Carbon\CarbonImmutable;

/**
 * What the host updater last wrote about the journal's version: the commit that runs, the newest commit of its branch,
 * whether an update runs now and when the updater last wrote that, the step it is in, when it started and finished, the
 * commit it goes to, how the last one went and why it failed, and when an update was requested and not taken yet.
 */
final class UpdateStatus extends JournalDto
{
    /**
     * What the updater writes for a commit it could not read.
     */
    private const string UNKNOWN_COMMIT = 'unknown';

    /**
     * What the updater writes while an update runs.
     */
    private const string RUNNING = 'yes';

    /**
     * How many minutes after it ended an update still shows as done or failed.
     */
    private const int SHOWN_MINUTES = 10;

    /**
     * How many seconds an update counts as running after the updater last wrote that it runs.
     */
    private const int HEARTBEAT_SECONDS = 30;

    /**
     * How many seconds a request the updater has not taken yet counts as an update running.
     */
    private const int REQUEST_SECONDS = 120;

    /**
     * @param  Option<string>  $installed
     * @param  Option<string>  $newest
     * @param  bool  $isRunning
     * @param  Option<UpdateResult>  $result
     * @param  Option<UpdateStep>  $step
     * @param  Option<CarbonImmutable>  $started
     * @param  Option<CarbonImmutable>  $finished
     * @param  Option<string>  $target
     * @param  Option<CarbonImmutable>  $heartbeat
     * @param  Option<CarbonImmutable>  $requested
     * @param  Option<ExtensionRun>  $extension  the run for an extension, which is no update of the journal
     * @param  Option<CarbonImmutable>  $stepped  when the step began
     * @param  bool  $waitsForAgents  whether the update waits until no agent works, so no new turn may start
     * @param  Option<CarbonImmutable>  $updated  when the journal was last updated
     * @param  Option<string>  $reason  why the last update failed, plain text from outside
     */
    public function __construct(
        public readonly Option $installed,
        public readonly Option $newest,
        public readonly bool $isRunning,
        public readonly Option $result,
        public readonly Option $step,
        public readonly Option $started,
        public readonly Option $finished,
        public readonly Option $target,
        public readonly Option $heartbeat,
        public readonly Option $requested,
        public readonly Option $extension = new None(),
        public readonly Option $stepped = new None(),
        public readonly bool $waitsForAgents = false,
        public readonly Option $updated = new None(),
        public readonly Option $reason = new None(),
    ) {}

    /**
     * The status the updater wrote, one name=value line each, with the time of a request it has not taken yet.
     *
     * @param  string  $text
     * @param  Option<CarbonImmutable>  $requested
     * @return self
     */
    public static function ofStatusFile(string $text, Option $requested): self
    {
        $values = self::valuesOf($text);
        $result = Option::fromArraysValue($values, 'result')->flatMap(self::resultOf(...));
        $step = Option::fromArraysValue($values, 'step')->flatMap(self::stepOf(...));

        return self::ofValues($values, $result, $step, $requested);
    }

    /**
     * The status of the values the updater wrote, with the result and the step already read from them; a request the
     * updater has not taken yet is a new run that started when it was made, at no step yet, so nothing of the run before
     * it shows.
     *
     * @param  array<string, string>  $values
     * @param  Option<UpdateResult>  $result
     * @param  Option<UpdateStep>  $step
     * @param  Option<CarbonImmutable>  $requested
     * @return self
     */
    private static function ofValues(array $values, Option $result, Option $step, Option $requested): self
    {
        $installed = self::commitAt($values, 'installed');
        $newest = self::commitAt($values, 'newest');
        $running = Option::fromArraysValue($values, 'running')->select(self::RUNNING);
        $startedBefore = Option::fromArraysValue($values, 'started')->flatMap(self::timeOf(...));
        $started = $requested->orElse($startedBefore);
        $runStep = $requested->isDefined() ? None::create() : $step;
        $targetBefore = self::commitAt($values, 'target');
        $target = $requested->isDefined() ? None::create() : $targetBefore;
        $finished = Option::fromArraysValue($values, 'finished')->flatMap(self::timeOf(...));
        $heartbeat = Option::fromArraysValue($values, 'beat')->flatMap(self::timeOf(...));
        $steppedBefore = Option::fromArraysValue($values, 'stepped')->flatMap(self::timeOf(...));
        $stepped = $requested->isDefined() ? new None() : $steppedBefore;
        $updated = Option::fromArraysValue($values, 'updated')->flatMap(self::timeOf(...));

        $reasonBefore = Option::fromArraysValue($values, 'reason');
        $reason = $requested->isDefined() || isset($values['change']) ? new None() : $reasonBefore;

        if ($updated->isEmpty() && $result->select(UpdateResult::Updated)->isDefined() && ! isset($values['change'])) {
            $updated = $finished;
        }

        return new self(
            $installed,
            $newest,
            $running->isDefined(),
            $result,
            $runStep,
            $started,
            $finished,
            $target,
            $heartbeat,
            $requested,
            self::extensionRun($requested, $values),
            $stepped,
            $requested->isEmpty() && Option::fromArraysValue($values, 'holds')->select(self::RUNNING)->isDefined(),
            $updated,
            $reason,
        );
    }

    /**
     * The status before the updater wrote one: only the commit the installer wrote down, if any, and the time of a
     * request the updater has not taken yet.
     *
     * @param  Option<string>  $installed
     * @param  Option<CarbonImmutable>  $requested
     * @return self
     */
    public static function ofInstalled(Option $installed, Option $requested): self
    {
        $knownCommit = $installed->filter(self::isKnownCommit(...));

        return new self(
            $knownCommit,
            None::create(),
            false,
            None::create(),
            None::create(),
            $requested,
            None::create(),
            None::create(),
            None::create(),
            $requested,
        );
    }

    /**
     * Whether an update works at the time: an update was just requested and the updater has not taken it yet, or the
     * updater wrote that one runs and its heartbeat, when it writes one, came within the last seconds, so the flag of an
     * updater that stopped short runs out by itself.
     */
    public function isUpdating(CarbonImmutable $now): bool
    {
        $cutoff = $now->subSeconds(self::HEARTBEAT_SECONDS);
        $hasStoppedBeating = $this->heartbeat->filter($cutoff->isAfter(...))->isDefined();
        $requestCutoff = $now->subSeconds(self::REQUEST_SECONDS);
        $isRequested = $this->requested->filter($requestCutoff->isBefore(...))->isDefined();

        return $isRequested || ($this->isRunning && ! $hasStoppedBeating);
    }

    /**
     * Whether the run shows as holding the journal: an update of it, or the switch-over of an extension.
     */
    public function isHoldingWork(CarbonImmutable $now): bool
    {
        if (! $this->isUpdating($now)) {
            return false;
        }

        $step = $this->extension->flatMap(static fn (ExtensionRun $run): Option => $run->step);

        return $this->extension->isEmpty() || $step->select(ExtensionStep::Switch)->isDefined();
    }

    /**
     * Whether no turn may start: an update of the journal waits for agents to end, or an extension switches over.
     */
    public function isHoldingTurns(CarbonImmutable $now): bool
    {
        if ($this->extension->isEmpty()) {
            return $this->waitsForAgents && $this->isUpdating($now);
        }

        return $this->isHoldingWork($now);
    }

    /**
     * Where the version stands at the time: an update working, the last one failed, a newer commit waiting, or else up
     * to date.
     */
    public function state(CarbonImmutable $now): VersionStatus
    {
        $isForExtension = $this->extension->isDefined();

        if ($this->isUpdating($now) && ! $isForExtension) {
            return VersionStatus::Updating;
        }

        if (! $isForExtension && $this->result->select(UpdateResult::Failed)->isDefined()) {
            return VersionStatus::Failed;
        }

        if ($this->newest->filterNot($this->isInstalled(...))->isDefined()) {
            return VersionStatus::NewerReady;
        }

        return VersionStatus::UpToDate;
    }

    /**
     * Whether the newest commit is known and is the one that runs.
     */
    public function hasNewest(): bool
    {
        return $this->newest->filter($this->isInstalled(...))->isDefined();
    }

    /**
     * Whether the updater wrote that an update runs and then wrote nothing for a while, within the last minutes.
     */
    private function isSilent(CarbonImmutable $now): bool
    {
        $cutoff = $now->subMinutes(self::SHOWN_MINUTES);

        return $this->isRunning && $this->heartbeat->filter($cutoff->isBefore(...))->isDefined();
    }

    /**
     * Which bar the settings show at the time: the update works, also when its updater went silent, or ended well or
     * failed within the last minutes; none otherwise.
     *
     * @param  CarbonImmutable  $now
     * @return Option<UpdateBarStatus>
     */
    public function barStatus(CarbonImmutable $now): Option
    {
        if ($this->extension->isDefined()) {
            return None::create();
        }

        if ($this->isUpdating($now) || $this->isSilent($now)) {
            return Option::fromValue(UpdateBarStatus::Working);
        }

        $cutoff = $now->subMinutes(self::SHOWN_MINUTES);
        $isRecent = $this->finished->map($cutoff->isBefore(...))->getOrElse(false);

        if (! $isRecent) {
            return None::create();
        }

        return $this->result->flatMap(self::endedBarOf(...));
    }

    /**
     * The values of the file by their names.
     *
     * @param  string  $text
     * @return array<string, string>
     */
    private static function valuesOf(string $text): array
    {
        $values = [];
        $lines = explode("\n", trim($text));

        foreach ($lines as $line) {
            $pair = explode('=', $line, 2);
            $isNameAndValue = count($pair) === 2;

            if ($isNameAndValue) {
                $values[$pair[0]] = trim($pair[1]);
            }
        }

        return $values;
    }

    /**
     * The commit under the name; none when the updater wrote none or could not read it.
     *
     * @param  array<string, string>  $values
     * @param  string  $name
     * @return Option<string>
     */
    private static function commitAt(array $values, string $name): Option
    {
        return Option::fromArraysValue($values, $name)->filter(self::isKnownCommit(...));
    }

    /**
     * Whether the text names a commit.
     */
    private static function isKnownCommit(string $commit): bool
    {
        return Option::fromValue($commit)->isDefined() && $commit !== self::UNKNOWN_COMMIT;
    }

    /**
     * The result the text names; none for an empty one.
     *
     * @param  string  $result
     * @return Option<UpdateResult>
     */
    private static function resultOf(string $result): Option
    {
        return Option::fromValue(UpdateResult::tryFrom($result));
    }

    /**
     * The step the text names; none for an empty one.
     *
     * @param  string  $step
     * @return Option<UpdateStep>
     */
    private static function stepOf(string $step): Option
    {
        return Option::fromValue(UpdateStep::tryFrom($step));
    }

    /**
     * The time of a count of seconds since 1970; none when the text is no count.
     *
     * @param  string  $seconds
     * @return Option<CarbonImmutable>
     */
    private static function timeOf(string $seconds): Option
    {
        return Option::fromValue($seconds)->filter(ctype_digit(...))->map(self::timestampOf(...));
    }

    /**
     * The time of a count of seconds since 1970.
     */
    private static function timestampOf(string $seconds): CarbonImmutable
    {
        return CarbonImmutable::createFromTimestamp((int) $seconds);
    }

    /**
     * The bar of an update that ended with the result: done when it updated, failed when it failed, none otherwise.
     *
     * @param  UpdateResult  $result
     * @return Option<UpdateBarStatus>
     */
    private static function endedBarOf(UpdateResult $result): Option
    {
        return match (true) {
            $result->is(UpdateResult::Updated) => new Some(UpdateBarStatus::Done),
            $result->is(UpdateResult::Failed) => new Some(UpdateBarStatus::Failed),
            default => new None(),
        };
    }

    /**
     * Whether the commit is the one that runs.
     */
    private function isInstalled(string $commit): bool
    {
        return $this->installed->select($commit)->isDefined();
    }

    /**
     * The run of an extension, unless an update was asked for.
     *
     * @param  Option<mixed>  $requested
     * @param  array<string, mixed>  $values
     * @return Option<ExtensionRun>
     */
    private static function extensionRun(Option $requested, array $values): Option
    {
        if ($requested->isDefined()) {
            return None::create();
        }

        return ExtensionRun::ofValues($values);
    }
}
