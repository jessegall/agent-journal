<?php

declare(strict_types=1);

namespace App\Http\AppContext\Resolvers;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Updates\CommitFormatter;
use App\Engine\Updates\Contracts\UpdateFolder;
use App\Engine\Updates\Dto\BuildPart;
use App\Engine\Updates\Dto\UpdateStatus;
use App\Engine\Updates\Enums\UpdateBarStatus;
use App\Engine\Updates\Enums\UpdateStep;
use App\Http\Data\UpdateBarData;
use App\Http\Dialogs\UpdateLogDialog;
use App\Http\Pages\Contracts\PageResolver;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Override;

/**
 * The bar above the settings, from the status the host updater last wrote; none when no update works or ended lately.
 *
 * @implements PageResolver<Option<UpdateBarData>>
 */
final readonly class UpdateBarDataResolver implements PageResolver
{
    public function __construct(
        private UpdateFolder $folder,
        private ResizeBarReader $resizes,
    ) {}

    /**
     * The bar for the update that works or ended lately, or else for a restart of Docker; none when there is none.
     *
     * @return Option<UpdateBarData>
     */
    #[Override]
    public function resolve(): Option
    {
        $status = $this->folder->status();

        return $status->barStatus(CarbonImmutable::now())
            ->map($this->barOf($status, ?))
            ->orElse($this->resizes->read());
    }

    /**
     * The bar of the status, with the texts of the step the update is in.
     */
    private function barOf(UpdateStatus $status, UpdateBarStatus $barStatus): UpdateBarData
    {
        $step = $status->step->getOrElse(UpdateStep::Build);
        $isWorking = $barStatus->is(UpdateBarStatus::Working);
        $stepNumber = $step->number();
        $workingStepLabel = Str::ucfirst($step->progressive());
        $number = $isWorking ? $stepNumber : 0;
        $stepLabel = Option::when($isWorking, $workingStepLabel);
        $startedAt = $status->stepped->orElse($status->started)->map(self::isoTimeOf(...));
        $logAction = Option::when($barStatus->is(UpdateBarStatus::Failed), UpdateLogDialog::openAction(...));

        return UpdateBarData::builder()
            ->status($barStatus)
            ->headline($this->headlineOf($status, $barStatus, $step))
            ->detail($this->detailOf($status, $barStatus, $step))
            ->steps(array_map(self::stepNameOf(...), UpdateStep::cases()))
            ->stepNumber($number)
            ->stepLabel($stepLabel)
            ->startedAt($startedAt)
            ->logAction($logAction)
            ->action(new None())
            ->reloadLabel(__('core.pages.settings.update_bar.reload_label'))
            ->closeLabel(__('core.pages.settings.update_bar.close_label'))
            ->build();
    }

    /**
     * The bold line: what the update does, did, or failed at.
     */
    private function headlineOf(UpdateStatus $status, UpdateBarStatus $barStatus, UpdateStep $step): string
    {
        $commit = $this->targetText($status);

        if ($barStatus->is(UpdateBarStatus::Done)) {
            return __('core.pages.settings.update_bar.headline.done', ['commit' => $commit]);
        }

        if ($barStatus->is(UpdateBarStatus::Failed)) {
            return $this->failedHeadlineOf($status, $commit);
        }

        if ($step->is(UpdateStep::Restart)) {
            return __('core.pages.settings.update_bar.headline.restarting');
        }

        return __('core.pages.settings.update_bar.headline.working', ['commit' => $commit]);
    }

    /**
     * The line of a failed update, with the step it failed in when the updater wrote one.
     */
    private function failedHeadlineOf(UpdateStatus $status, string $commit): string
    {
        if ($status->step->isEmpty()) {
            return __('core.pages.settings.update_bar.headline.failed_early', ['commit' => $commit]);
        }

        $step = $status->step->get()->progressive();

        return __('core.pages.settings.update_bar.headline.failed', [
            'commit' => $commit,
            'step' => $step,
        ]);
    }

    /**
     * The muted line: the part the build works on, or after a failure which version keeps running and why it failed.
     *
     * @param  UpdateStatus  $status
     * @param  UpdateBarStatus  $barStatus
     * @param  UpdateStep  $step
     * @return Option<string>
     */
    private function detailOf(UpdateStatus $status, UpdateBarStatus $barStatus, UpdateStep $step): Option
    {
        if ($barStatus->is(UpdateBarStatus::Working)) {
            return $this->partBuiltIn($step)
                ->filterNot(static fn (BuildPart $part): bool => $part->isProgram)
                ->map(self::partTextOf(...));
        }

        if ($barStatus->is(UpdateBarStatus::Failed)) {
            return $this->failureDetailOf($status);
        }

        return new None();
    }

    /**
     * The version that still runs, unless the update reached the new one, with the reason when the updater wrote one.
     *
     * @param  UpdateStatus  $status
     * @return Option<string>
     */
    private function failureDetailOf(UpdateStatus $status): Option
    {
        $kept = $status->installed
            ->filterNot(static fn (string $commit): bool => $status->target->select($commit)->isDefined())
            ->map(CommitFormatter::shortOf(...))
            ->map(self::keepsRunningOf(...));

        return $status->reason->map($this->reasonAfter(?, $kept))->orElse($kept);
    }

    /**
     * The reason, after the line of the version that still runs when there is one.
     *
     * @param  string  $reason
     * @param  Option<string>  $kept
     * @return string
     */
    private function reasonAfter(string $reason, Option $kept = new None()): string
    {
        foreach ($kept as $line) {
            return "{$line} · {$reason}";
        }

        return $reason;
    }

    /**
     * The part of the images the step builds; none for a step that builds none.
     *
     * @param  UpdateStep  $step
     * @return Option<BuildPart>
     */
    private function partBuiltIn(UpdateStep $step): Option
    {
        if ($step->isNot(UpdateStep::Build)) {
            return new None();
        }

        return $this->buildPart();
    }

    /**
     * The part of the images the build works on, as its log stands.
     *
     * @return Option<BuildPart>
     */
    private function buildPart(): Option
    {
        return $this->folder->lastLog()->flatMap(BuildPart::ofLog(...));
    }

    /**
     * The image being built and its place among them, such as hooks, 3 of 3.
     */
    private static function partTextOf(BuildPart $part): string
    {
        return __('core.pages.settings.update_bar.part.stage', [
            'name' => $part->stage,
            'number' => $part->number,
            'count' => $part->count,
        ]);
    }

    /**
     * The commit the update goes to, shortened; words for one not known.
     */
    private function targetText(UpdateStatus $status): string
    {
        $unknownText = __('core.pages.settings.update_bar.unknown_commit');

        return $status->target->map(CommitFormatter::shortOf(...))->getOrElse($unknownText);
    }

    /**
     * The line that says which version the journal keeps running.
     */
    private static function keepsRunningOf(string $commit): string
    {
        return __('core.pages.settings.update_bar.detail.failed', ['commit' => $commit]);
    }

    /**
     * The name of a step as the bar names it.
     */
    private static function stepNameOf(UpdateStep $step): string
    {
        return $step->label();
    }

    /**
     * A time as ISO 8601.
     */
    private static function isoTimeOf(CarbonImmutable $time): string
    {
        return $time->toIso8601String();
    }
}
