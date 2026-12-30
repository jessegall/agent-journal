<?php

declare(strict_types=1);

namespace App\Http\AppContext\Resolvers;

use App\Engine\Machine\MachineShares;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\Updates\Commands\CancelDockerMemory\CancelDockerMemoryCommand;
use App\Engine\Updates\Commands\RequestDockerMemory\RequestDockerMemoryCommand;
use App\Engine\Updates\Commands\RestartDocker\RestartDockerCommand;
use App\Engine\Updates\DockerMemoryFolder;
use App\Engine\Updates\Dto\DockerResize;
use App\Engine\Updates\Enums\DockerResizeStep;
use App\Engine\Updates\Enums\UpdateBarStatus;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\PageActionData;
use App\Http\Data\UpdateBarData;

/**
 * The bar above every page for a restart of Docker with another amount of memory, in the shape of the bar of an update.
 */
final readonly class ResizeBarReader
{
    public function __construct(
        private DockerMemoryFolder $folder,
        private Settings $settings,
    ) {}

    /**
     * The bar of the restart that runs or ended a moment ago; none without one.
     *
     * @return Option<UpdateBarData>
     */
    public function read(): Option
    {
        return $this->folder->resize()->map($this->barOf(...));
    }

    /**
     * The bar of the restart.
     */
    private function barOf(DockerResize $resize): UpdateBarData
    {
        $headline = $this->headline($resize);

        return UpdateBarData::builder()
            ->status($resize->state)
            ->headline($headline)
            ->detail(Option::when(! $resize->isRestartOnly(), fn (): string => $this->detailOf($resize)))
            ->steps(array_map(static fn (DockerResizeStep $step): string => $step->label(), DockerResizeStep::cases()))
            ->stepNumber($resize->isRunning() ? $resize->step->number() : 0)
            ->stepLabel(Option::when($resize->isRunning(), self::stepLabelOf($resize->step)))
            ->startedAt(new Some($resize->startedAt->toIso8601String()))
            ->logAction(new None())
            ->action($this->actionOf($resize))
            ->reloadLabel(__('core.pages.settings.update_bar.reload_label'))
            ->closeLabel(__('core.pages.settings.update_bar.close_label'))
            ->build();
    }

    /**
     * What happens or happened, in a few words.
     */
    private static function headlineOf(UpdateBarStatus $state): string
    {
        return match ($state) {
            UpdateBarStatus::Working => __('core.pages.settings.resize_bar.headline.working'),
            UpdateBarStatus::Done => __('core.pages.settings.resize_bar.headline.done'),
            UpdateBarStatus::Failed => __('core.pages.settings.resize_bar.headline.failed'),
        };
    }

    /**
     * What happens or happened to a restart that keeps the memory.
     */
    private static function restartHeadlineOf(UpdateBarStatus $state): string
    {
        return match ($state) {
            UpdateBarStatus::Working => __('core.pages.settings.resize_bar.headline.working'),
            UpdateBarStatus::Done => __('core.pages.settings.resize_bar.headline.restarted'),
            UpdateBarStatus::Failed => __('core.pages.settings.resize_bar.headline.not_restarted'),
        };
    }

    /**
     * The amounts: from what to what while it runs, and after it what Docker has and how many agents work at once.
     */
    private function detailOf(DockerResize $resize): string
    {
        $from = self::gigabytes($resize->fromMegabytes);
        $to = self::gigabytes($resize->toMegabytes);
        $agents = $this->settings->numberOf(MachineShares::AGENTS_AT_ONCE);

        return match ($resize->state) {
            UpdateBarStatus::Working => __('core.pages.settings.resize_bar.detail.working', compact('from', 'to')),
            UpdateBarStatus::Done => trans_choice('core.pages.settings.resize_bar.detail.done', $agents, compact('to')),
            UpdateBarStatus::Failed => __('core.pages.settings.resize_bar.detail.failed', compact('from')),
        };
    }

    /**
     * Where the restart stands, such as Step 1 of 3, agents.
     */
    private static function stepLabelOf(DockerResizeStep $step): string
    {
        return __('core.pages.settings.update_bar.step_label', [
            'number' => $step->number(),
            'count' => count(DockerResizeStep::cases()),
            'step' => $step->label(),
        ]);
    }

    /**
     * Cancel while agents still finish, and Try again after a failure.
     *
     * @param  DockerResize  $resize
     * @return Option<PageActionData>
     */
    private function actionOf(DockerResize $resize): Option
    {
        if ($resize->canCancel()) {
            return new Some(PageActionData::post(
                __('core.frontend.words.cancel'),
                ReaderActionAddress::withoutRecord(CancelDockerMemoryCommand::class),
            ));
        }

        $retried = $resize->isRestartOnly() ? RestartDockerCommand::class : RequestDockerMemoryCommand::class;

        $hasFailed = $resize->state->is(UpdateBarStatus::Failed);

        return Option::when($hasFailed, static fn (): PageActionData => PageActionData::post(
            __('core.frontend.words.try_again'),
            ReaderActionAddress::withoutRecord($retried),
        ));
    }

    /**
     * The megabytes in gigabytes, without decimals for a whole number of them.
     */
    private static function gigabytes(int $megabytes): string
    {
        return rtrim(rtrim(number_format($megabytes / 1024, 1, '.', ''), '0'), '.');
    }

    /**
     * What the bar says about the resize.
     */
    private function headline(DockerResize $resize): string
    {
        if ($resize->isRestartOnly()) {
            return self::restartHeadlineOf($resize->state);
        }

        return self::headlineOf($resize->state);
    }
}
