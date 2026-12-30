<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Extensions\Commands\StopExtensionInstall\StopExtensionInstallCommand;
use App\Engine\Extensions\ExtensionList;
use App\Engine\Extensions\Models\Extension;
use App\Engine\Extensions\Models\ExtensionVersion;
use App\Engine\Extensions\Models\PendingExtensionChange;
use App\Engine\Git\RepositoryAddress;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Updates\Contracts\UpdateFolder;
use App\Engine\Updates\Dto\ExtensionRun;
use App\Engine\Updates\Enums\ExtensionChange;
use App\Engine\Updates\Enums\ExtensionFailure;
use App\Engine\Updates\Enums\ExtensionStep;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\ExtensionRunData;
use App\Http\Data\ExtensionStepData;
use App\Http\Data\PageActionData;
use App\Http\Enums\ExtensionStepState;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Str;

/**
 * Reads how the install of one version or the removal of an extension goes, from what the updater last wrote and from a request it has not taken yet.
 */
final readonly class ExtensionRunReader
{
    public function __construct(
        private UpdateFolder $folder,
        private ExtensionList $list,
    ) {}

    /**
     * The run of the version while it is under way or after it failed; none else, and none for one the user stopped.
     *
     * @param  ExtensionVersion  $version
     * @param  Option<PageActionData>  $retry  what installs it again
     * @return Option<ExtensionRunData>
     */
    public function runOf(ExtensionVersion $version, Option $retry = new None()): Option
    {
        $id = Str::lower($version->id);
        $status = $this->folder->status();

        if ($this->folder->requestedExtensionVersion()->select($id)->isDefined()) {
            return new Some($this->underWay($version));
        }

        $run = $status->extension->filter(
            static fn (ExtensionRun $found): bool => $found->id === $id && $found->change->is(ExtensionChange::Install),
        );

        foreach ($run as $found) {
            if ($found->hasFailed()) {
                if ($found->wasStoppedWithAllBack()) {
                    return new None();
                }

                return new Some($this->failed($version, $found, $retry));
            }

            if ($status->isUpdating(CarbonImmutable::now())) {
                return new Some($this->underWay($version, new Some($found)));
            }
        }

        return new None();
    }

    /**
     * How the extension is taken away, or its kept data deleted, while that is under way or after it failed; none else,
     * and none for one the user stopped.
     *
     * @param  Extension  $extension
     * @param  Option<PageActionData>  $retry  what asks for it again
     * @return Option<ExtensionRunData>
     */
    public function removalOf(Extension $extension, Option $retry = new None()): Option
    {
        $id = Str::lower($extension->id);
        $status = $this->folder->status();

        if ($this->folder->requestedExtensionRemoval()->select($id)->isDefined()) {
            return new Some($this->removing($extension));
        }

        $run = $status->extension->filter(
            static fn (ExtensionRun $found): bool => $found->id === $id
                && ! $found->change->is(ExtensionChange::Install),
        );

        foreach ($run as $found) {
            if ($found->hasFailed()) {
                if ($found->wasStoppedWithAllBack()) {
                    return new None();
                }

                return new Some($this->failedRemoval($extension, $found, $retry));
            }

            if ($status->isUpdating(CarbonImmutable::now())) {
                return new Some($this->removing($extension, new Some($found)));
            }
        }

        return new None();
    }

    /**
     * What to say once the user's stop of this version is done; none for any other run.
     *
     * @param  ExtensionVersion  $version
     * @return Option<string>
     */
    public function stoppedNoticeOf(ExtensionVersion $version): Option
    {
        $id = Str::lower($version->id);

        if ($this->folder->requestedExtensionVersion()->select($id)->isDefined()) {
            return new None();
        }

        return $this->folder->extensionRun()
            ->filter(static fn (ExtensionRun $found): bool => $found->id === $id && $found->wasStoppedWithAllBack())
            ->map(static fn (): string => __('core.pages.settings.extensions.run.stopped'));
    }

    /**
     * The run while it works; none of the updater's yet while it waits to start.
     *
     * @param  ExtensionVersion  $version
     * @param  Option<ExtensionRun>  $run
     * @return ExtensionRunData
     */
    private function underWay(ExtensionVersion $version, Option $run = new None()): ExtensionRunData
    {
        $step = $run->flatMap(static fn (ExtensionRun $found): Option => $found->step);
        $position = $step->map(static fn (ExtensionStep $found): int => $found->position());

        $steps = array_map(
            static function (ExtensionStep $each) use ($position, $run): ExtensionStepData {
                $state = match (true) {
                    $position->isEmpty() => ExtensionStepState::Waiting,
                    $each->position() < $position->get() => ExtensionStepState::Done,
                    $each->position() === $position->get() => ExtensionStepState::Now,
                    default => ExtensionStepState::Waiting,
                };

                $took = self::tookOfDoneStep($state, $each, $run);

                return ExtensionStepData::from([
                    'name' => $each->label(),
                    'state' => $state,
                    'took' => $took,
                ]);
            },
            ExtensionStep::cases(),
        );

        $time = $run->flatMap(static fn (ExtensionRun $found): Option => $found->started)->map(
            static fn (CarbonImmutable $at): string => $at->diffForHumans(null, CarbonInterface::DIFF_ABSOLUTE, true),
        );

        $line = $time->map(
            static fn (string $words): string => __('core.pages.settings.extensions.run.running', ['time' => $words]),
        )->getOrElse(__('core.pages.settings.extensions.run.waiting'));

        $canStop = $step
            ->map(static fn (ExtensionStep $found): bool => $found->canStop(ExtensionChange::Install))
            ->getOrElse(true);

        $stop = $this->stopAction($canStop, $version->id);

        return ExtensionRunData::from([
            'title' => __('core.pages.settings.extensions.run.title', ['name' => self::nameOf($version)]),
            'line' => $line,
            'isFailed' => false,
            'progress' => $position->map(static fn (int $at): float => ($at + 0.4) / 6)->getOrElse(0.0),
            'steps' => $steps,
            'footText' => __('core.pages.settings.extensions.run.foot'),
            'stop' => $stop,
            'retry' => new None(),
            'report' => new None(),
            'closeLabel' => __('core.pages.settings.extensions.run.close'),
        ]);
    }

    /**
     * The removal while it works; none of the updater's yet while it waits to start.
     *
     * @param  Extension  $extension
     * @param  Option<ExtensionRun>  $run
     * @return ExtensionRunData
     */
    private function removing(Extension $extension, Option $run = new None()): ExtensionRunData
    {
        $unrunChange = $extension->removal_deletes_data
            ? ExtensionChange::UninstallDelete
            : ExtensionChange::UninstallKeep;

        $change = $run->map(static fn (ExtensionRun $found): ExtensionChange => $found->change)
            ->getOrElse($unrunChange);

        $takesOut = $this->takesOut($extension, $run);
        $parts = self::removalStepsOf($extension, $change, $takesOut);
        $step = $run->flatMap(static fn (ExtensionRun $found): Option => $found->step);
        $at = $step->map(static fn (ExtensionStep $found): int => (int) array_search($found, $parts, true));

        $steps = array_map(
            static function (ExtensionStep $each, int $place) use ($at, $run): ExtensionStepData {
                $state = match (true) {
                    $at->isEmpty() => ExtensionStepState::Waiting,
                    $place < $at->get() => ExtensionStepState::Done,
                    $place === $at->get() => ExtensionStepState::Now,
                    default => ExtensionStepState::Waiting,
                };

                $took = self::tookOfDoneStep($state, $each, $run);

                return ExtensionStepData::from([
                    'name' => self::removalLabelOf($each),
                    'state' => $state,
                    'took' => $took,
                ]);
            },
            $parts,
            array_keys($parts),
        );

        $line = $run->flatMap(static fn (ExtensionRun $found): Option => $found->started)
            ->map(static fn (CarbonImmutable $at): string => __('core.pages.settings.extensions.removal.running', [
                'time' => $at->diffForHumans(null, CarbonInterface::DIFF_ABSOLUTE, true),
            ]))
            ->getOrElse(__('core.pages.settings.extensions.removal.waiting'));

        $canStop = $step->map(static fn (ExtensionStep $found): bool => $found->canStop($change))->getOrElse(true);
        $stop = $this->stopAction($canStop, $extension->id);
        $title = $takesOut ? 'title' : 'data_title';
        $count = count($parts);
        $footText = Option::when($takesOut, static fn (): string => __('core.pages.settings.extensions.run.foot'));

        return ExtensionRunData::from([
            'title' => __("core.pages.settings.extensions.removal.{$title}", ['name' => self::titleOf($extension)]),
            'line' => $line,
            'isFailed' => false,
            'progress' => $at->map(static fn (int $place): float => ($place + 0.4) / $count)->getOrElse(0.0),
            'steps' => $steps,
            'footText' => $footText,
            'stop' => $stop,
            'retry' => new None(),
            'report' => new None(),
            'closeLabel' => __('core.pages.settings.extensions.run.close'),
        ]);
    }

    /**
     * The removal that failed: the steps up to the one it failed in, and what is back or kept.
     *
     * @param  Extension  $extension
     * @param  ExtensionRun  $run
     * @param  Option<PageActionData>  $retry
     * @return ExtensionRunData
     */
    private function failedRemoval(
        Extension $extension,
        ExtensionRun $run,
        Option $retry = new None(),
    ): ExtensionRunData {
        $takesOut = $this->takesOut($extension, new Some($run));
        $parts = self::removalStepsOf($extension, $run->change, $takesOut);

        $failedAt = $run->step
            ->map(static fn (ExtensionStep $found): int => (int) array_search($found, $parts, true))
            ->getOrElse(0);

        $note = $run->failure->map(static fn ($failure): string => $failure->words());

        $steps = array_map(
            self::removalStepOf(?, ?, $failedAt, $run, $note),
            array_slice($parts, 0, $failedAt + 1),
            range(0, $failedAt),
        );

        if ($run->isBack) {
            $steps[] = ExtensionStepData::from([
                'name' => __('core.pages.settings.extensions.run.put_back'),
                'state' => ExtensionStepState::Done,
                'took' => self::tookOf($run, 'back'),
            ]);
        }

        $isGone = ! $this->list->holds($extension->package);

        $line = match (true) {
            $isGone && $takesOut => __('core.pages.settings.extensions.removal.data_stays'),
            $isGone => __('core.pages.settings.extensions.removal.data_untouched'),
            $run->isBack => __('core.pages.settings.extensions.run.back'),
            default => __('core.pages.settings.extensions.run.not_back'),
        };

        $title = $isGone ? 'data_failed_title' : 'failed_title';

        return ExtensionRunData::from([
            'title' => __("core.pages.settings.extensions.removal.{$title}", ['name' => self::titleOf($extension)]),
            'line' => $line,
            'isFailed' => true,
            'progress' => 0.0,
            'steps' => $steps,
            'footText' => new None(),
            'stop' => new None(),
            'retry' => $retry,
            'report' => $run->detail->orElse($note),
            'closeLabel' => __('core.pages.settings.extensions.run.close'),
        ]);
    }

    /**
     * Whether the removal takes the extension out of the journal, not only its kept data away.
     *
     * @param  Extension  $extension
     * @param  Option<ExtensionRun>  $run
     * @return bool
     */
    private function takesOut(Extension $extension, Option $run = new None()): bool
    {
        $hasBuilt = $run->filter(static fn (ExtensionRun $found): bool => $found->hasReached('build'))->isDefined();

        return $hasBuilt || $this->list->holds($extension->package);
    }

    /**
     * The steps a removal of the change has, in the order the host updater takes them.
     *
     * @param  Extension  $extension
     * @param  ExtensionChange  $change
     * @param  bool  $takesOut
     * @return list<ExtensionStep>
     */
    private static function removalStepsOf(Extension $extension, ExtensionChange $change, bool $takesOut): array
    {
        $deletes = $change->is(ExtensionChange::UninstallDelete);

        return array_values(array_filter([
            ExtensionStep::Fetch,
            $takesOut ? ExtensionStep::Build : null,
            $takesOut ? ExtensionStep::Switch : null,
            $deletes && $extension->removal_backs_up ? ExtensionStep::Backup : null,
            $deletes ? ExtensionStep::Tables : null,
        ]));
    }

    /**
     * The words for a step of a removal.
     */
    private static function removalLabelOf(ExtensionStep $step): string
    {
        return __("core.pages.settings.extensions.removal.steps.{$step->value}");
    }

    /**
     * What stops the approved change of the version or extension; none when it was stopped or none was approved.
     *
     * @param  string  $targetId
     * @return Option<PageActionData>
     */
    private static function stopActionOf(string $targetId): Option
    {
        $change = PendingExtensionChange::query()->forTarget($targetId)->first();

        if ($change === null || $change->stopped_at !== null) {
            return new None();
        }

        return new Some(PageActionData::post(
            __('core.pages.settings.extensions.run.stop'),
            ReaderActionAddress::withoutRecord(StopExtensionInstallCommand::class, ['changeId' => $change->id]),
        ));
    }

    /**
     * The title of the extension, or its package name when it has none.
     */
    private static function titleOf(Extension $extension): string
    {
        return $extension->title->getOrElse($extension->package);
    }

    /**
     * The run that failed: the steps up to the one it failed in, what is back, and a report to send.
     *
     * @param  ExtensionVersion  $version
     * @param  ExtensionRun  $run
     * @param  Option<PageActionData>  $retry
     * @return ExtensionRunData
     */
    private function failed(ExtensionVersion $version, ExtensionRun $run, Option $retry = new None()): ExtensionRunData
    {
        $at = $run->step->map(static fn (ExtensionStep $found): int => $found->position())->getOrElse(0);
        $note = $run->failure->map(static fn ($failure): string => $failure->words());

        $reached = array_slice(ExtensionStep::cases(), 0, $at + 1);

        $steps = array_map(self::runStepOf(?, $at, $run, $note), $reached);

        if ($run->isBack) {
            $steps[] = ExtensionStepData::from([
                'name' => __('core.pages.settings.extensions.run.put_back'),
                'state' => ExtensionStepState::Done,
                'took' => self::tookOf($run, 'back'),
            ]);
        }

        $line = match (true) {
            ! $run->isBack => __('core.pages.settings.extensions.run.not_back'),
            $run->hasRun => __('core.pages.settings.extensions.run.ran'),
            default => __('core.pages.settings.extensions.run.back'),
        };

        $report = implode("\n", [
            ...$run->detail->orElse($note),
            __('core.pages.settings.extensions.run.report_version', [
                'name' => self::nameOf($version),
                'version' => $version->version,
            ]),
        ]);

        $maker = RepositoryAddress::ownerNameOf($version->extension->address);

        // A try that did not run says nothing of the extension, so there is nothing for its maker.
        $isUnrun = $run->failure->select(ExtensionFailure::Try)->isDefined();

        $footText = Option::when(
            ! $isUnrun,
            static fn (): string => __('core.pages.settings.extensions.run.send', ['maker' => $maker]),
        );

        return ExtensionRunData::from([
            'title' => __('core.pages.settings.extensions.run.failed_title', ['name' => self::nameOf($version)]),
            'line' => $line,
            'isFailed' => true,
            'progress' => 0.0,
            'steps' => $steps,
            'footText' => $footText,
            'stop' => new None(),
            'retry' => $retry,
            'report' => $report,
            'closeLabel' => __('core.pages.settings.extensions.run.close'),
        ]);
    }

    /**
     * How long the part lasted in words, such as "1 min 40 s"; none when the status holds no time for it.
     *
     * @param  ExtensionRun  $run
     * @param  string  $part
     * @return Option<string>
     */
    private static function tookOf(ExtensionRun $run, string $part): Option
    {
        return $run->secondsOf($part)->map(static fn (int $seconds): string => $seconds < 60
            ? __('core.pages.settings.extensions.run.seconds', ['seconds' => $seconds])
            : __('core.pages.settings.extensions.run.minutes', [
                'minutes' => intdiv($seconds, 60),
                'seconds' => $seconds % 60,
            ]));
    }

    /**
     * The title of the version's extension.
     */
    private static function nameOf(ExtensionVersion $version): string
    {
        return self::titleOf($version->extension);
    }

    /**
     * How long the step took, when it is done.
     *
     * @param  ExtensionStepState  $state
     * @param  ExtensionStep  $each
     * @param  Option<ExtensionRun>  $run
     * @return Option<string>
     */
    private static function tookOfDoneStep(ExtensionStepState $state, ExtensionStep $each, Option $run = new None()): Option
    {
        if ($state !== ExtensionStepState::Done) {
            return new None();
        }

        return $run->flatMap(self::tookOf(?, $each->value));
    }

    /**
     * The action that stops the run of the target, when it can stop.
     *
     * @param  bool  $canStop
     * @param  string  $targetId
     * @return Option<PageActionData>
     */
    private function stopAction(bool $canStop, string $targetId): Option
    {
        if (! $canStop) {
            return new None();
        }

        return self::stopActionOf($targetId);
    }

    /**
     * The step of a removal that stopped: done before the step it failed at, failed at it.
     *
     * @param  ExtensionStep  $each
     * @param  int  $place
     * @param  int  $failedAt
     * @param  ExtensionRun  $run
     * @param  Option<string>  $note
     * @return ExtensionStepData
     */
    private static function removalStepOf(
        ExtensionStep $each,
        int $place,
        int $failedAt,
        ExtensionRun $run,
        Option $note = new None(),
    ): ExtensionStepData {
        $name = self::removalLabelOf($each);

        if ($place < $failedAt) {
            return self::doneStepOf($name, $run, $each);
        }

        return ExtensionStepData::from([
            'name' => $name,
            'state' => ExtensionStepState::Failed,
            'note' => $note,
        ]);
    }

    /**
     * The step of a run that stopped: done before the step it failed at, failed at it.
     *
     * @param  ExtensionStep  $each
     * @param  int  $at
     * @param  ExtensionRun  $run
     * @param  Option<string>  $note
     * @return ExtensionStepData
     */
    private static function runStepOf(ExtensionStep $each, int $at, ExtensionRun $run, Option $note = new None()): ExtensionStepData
    {
        if ($each->position() < $at) {
            return self::doneStepOf($each->label(), $run, $each);
        }

        return ExtensionStepData::from([
            'name' => $each->label(),
            'state' => ExtensionStepState::Failed,
            'note' => $note,
        ]);
    }

    /**
     * The step that is done, with how long it took.
     */
    private static function doneStepOf(string $name, ExtensionRun $run, ExtensionStep $step): ExtensionStepData
    {
        return ExtensionStepData::from([
            'name' => $name,
            'state' => ExtensionStepState::Done,
            'took' => self::tookOf($run, $step->value),
        ]);
    }
}
