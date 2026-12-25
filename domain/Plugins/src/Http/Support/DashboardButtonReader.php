<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\JournalOwners;
use App\Engine\Bus\Command;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Actions\ReaderActionAddress;
use Carbon\CarbonInterface;
use Domain\Plugins\Commands\CancelPluginCheck\CancelPluginCheckCommand;
use Domain\Plugins\Commands\PressDashboardButton\PressDashboardButtonCommand;
use Domain\Plugins\Commands\StopDashboardButton\StopDashboardButtonCommand;
use Domain\Plugins\Dashboards\DashboardButton;
use Domain\Plugins\Data\DashboardButtonBlockData;
use Domain\Plugins\Data\PressedButtonData;
use Domain\Plugins\Dto\PluginToolDescription;
use Domain\Plugins\Enums\CheckRunState;
use Domain\Plugins\Enums\DashboardButtonStatus;
use Domain\Plugins\Enums\PluginToolRun;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Models\ProjectPlugin;

/**
 * Reads how a button of a dashboard stands for who looks at it.
 */
final readonly class DashboardButtonReader
{
    public function __construct(private CurrentActor $current, private JournalOwners $owners) {}

    /**
     * Whether the viewer can press the buttons, as who may start a check does.
     */
    public function canPress(): bool
    {
        return $this->owners->includes($this->current->actor());
    }

    /**
     * The button with how its tool goes or went, when it is the one that was pressed last.
     */
    public function read(DashboardButton $button, ProjectPlugin $choice): DashboardButtonBlockData
    {
        $pressed = Option::fromValue($choice->dashboard?->pressed_button)
            ->filter(static fn (PressedButtonData $last): bool => $last->key === $button->key());

        $pressHref = self::addressOf(PressDashboardButtonCommand::class, $choice, [
            'projectPlugin' => $choice->id,
            'button' => $button->key(),
        ]);

        return DashboardButtonBlockData::from([
            'label' => $button->label,
            'key' => $button->key(),
            'status' => DashboardButtonStatus::Rest,
            'busyWord' => self::busyWordOf($button, $choice),
            'pressHref' => $pressHref,
            ...$pressed->map(self::progressOf($choice, ?))->getOrElse([]),
        ]);
    }

    /**
     * What stands beside the time while the tool of the button runs.
     */
    private static function busyWordOf(DashboardButton $button, ProjectPlugin $choice): string
    {
        $check = $choice->toolWith($button->tool)
            ->filter(static fn (PluginToolDescription $tool): bool => $tool->runs->is(PluginToolRun::Process));

        if ($check->isDefined()) {
            return __('plugins.dashboard.button.checking');
        }

        return __('plugins.dashboard.button.running');
    }

    /**
     * How the tool of the button that was pressed last goes or went; nothing for one whose end was lost.
     *
     * @param  ProjectPlugin  $choice
     * @param  PressedButtonData  $pressed
     * @return array<string, mixed>
     */
    private static function progressOf(ProjectPlugin $choice, PressedButtonData $pressed): array
    {
        foreach ($pressed->checkRunId as $runId) {
            return $choice->root->checkRuns()->whereKey($runId)->option()
                ->map(self::checkProgressOf($choice, ?))
                ->getOrElse([]);
        }

        if ($pressed->isToolRunning()) {
            $stopHref = self::addressOf(StopDashboardButtonCommand::class, $choice, ['projectPlugin' => $choice->id]);

            return self::busyWith($stopHref, new Some($pressed->startedAt));
        }

        if ($pressed->endedAt->isEmpty()) {
            return [];
        }

        return [
            'status' => $pressed->hasFailed ? DashboardButtonStatus::Failed : DashboardButtonStatus::Done,
            'endedAt' => $pressed->endedAt,
            'text' => $pressed->text,
        ];
    }

    /**
     * How the check goes or went that the button started. One that was stopped is at rest, and so is one that ended well
     * once the dashboard shows its result.
     *
     * @param  ProjectPlugin  $choice
     * @param  PluginCheckRun  $run
     * @return array<string, mixed>
     */
    private static function checkProgressOf(ProjectPlugin $choice, PluginCheckRun $run): array
    {
        if (! $run->state->isEnded()) {
            $stopHref = self::addressOf(CancelPluginCheckCommand::class, $choice, ['run' => $run->id]);

            $since = Option::fromValue($run->started_at)->orElse(Option::fromValue($run->created_at));

            return self::busyWith($stopHref, $since);
        }

        if ($run->state->is(CheckRunState::Cancelled) || self::isShown($choice, $run)) {
            return [];
        }

        return [
            'status' => $run->state->hasReport() ? DashboardButtonStatus::Done : DashboardButtonStatus::Failed,
            'endedAt' => Option::fromValue($run->ended_at?->toIso8601String()),
        ];
    }

    /**
     * Whether the dashboard was made after the check gave its result.
     */
    private static function isShown(ProjectPlugin $choice, PluginCheckRun $run): bool
    {
        return $run->state->hasReport()
            && $choice->dashboard?->made_at !== null
            && ! $choice->dashboard->isOlderThan($run);
    }

    /**
     * A tool that runs since the time, with where it is stopped.
     *
     * @param  string  $stopHref
     * @param  Option<CarbonInterface>  $since
     * @return array<string, mixed>
     */
    private static function busyWith(string $stopHref, Option $since = new None()): array
    {
        return [
            'status' => DashboardButtonStatus::Busy,
            'since' => $since->map(static fn (CarbonInterface $time): string => $time->toIso8601String()),
            'stopHref' => new Some($stopHref),
        ];
    }

    /**
     * Where the command on the plugin is sent.
     *
     * @param  class-string<Command<mixed>>  $command
     * @param  ProjectPlugin  $choice
     * @param  array<string, string>  $values
     * @return string
     */
    private static function addressOf(string $command, ProjectPlugin $choice, array $values): string
    {
        return ReaderActionAddress::of($command, $choice->plugin_id, [...$values, ...ReaderActionAddress::QUIET]);
    }
}
