<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\ListQuery;
use App\Engine\Setups\Dtos\Setup;
use App\Engine\Setups\Enums\SetupRunStatus;
use App\Engine\Setups\Models\SetupRun;
use App\Engine\Setups\SetupRegistry;
use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use App\Http\Data\PageActionData;
use App\Http\Data\PageNoticeData;
use App\Http\Layouts\ListPageLayout;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Override;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Settings > Setups: every setup the journal offers, with how far the viewer came and the way to start, continue or
 * restart it.
 *
 * @extends ListPageLayout<SetupRun>
 */
#[TypeScript]
final class SetupsIndexPage extends ListPageLayout
{
    #[Hidden, FromContainer(CurrentActor::class)]
    public CurrentActor $current;

    #[Hidden, FromContainer(SetupRegistry::class)]
    public SetupRegistry $setups;

    /**
     * The page's Inertia component.
     */
    #[Override]
    public function component(): string
    {
        return 'settings/Setups';
    }

    #[Override]
    protected function title(): string
    {
        return 'Setups';
    }

    #[Override]
    protected function query(): ListQuery
    {
        $setups = array_filter($this->setups->all(), $this->isSearched(...));
        $runs = array_values(array_map($this->runOf(...), $setups));
        $count = count($runs);
        $records = new LengthAwarePaginator($runs, $count, max($count, 1));

        return new ListQuery($records);
    }

    /**
     * Draws a setup with how far the viewer came and its actions.
     *
     * @param  SetupRun  $record
     * @return ListPageItemData
     */
    #[Override]
    protected function itemOf(Model $record): ListPageItemData
    {
        $setup = $this->setups->find($record->setup)->get();
        $actions = $this->actionsOf($setup, $record);
        $href = $setup->hrefOf($record->stage);
        $line = $this->lineOf($setup, $record);
        $mark = $this->markOf($record->status);

        return ListPageItemData::from([
            'key' => $setup->key,
            'label' => $setup->title,
            'line' => $line,
            'href' => $href,
            'icon' => Icon::Settings,
            'mark' => $mark,
            'markLabel' => $record->status->label(),
            'actions' => $actions,
        ]);
    }

    #[Override]
    protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::from([
            'icon' => Icon::Settings,
            'title' => 'Setups',
            'text' => 'Each setup walks you through a part of the journal.',
        ]);
    }

    #[Override]
    protected function note(): Option
    {
        return new Some('Setups you skip wait here. Restart one to go through it again.');
    }

    #[Override]
    protected function listHref(): string
    {
        return route('settings.setups');
    }

    // ----------[ Internals ]----------

    /**
     * Whether the setup's title holds the searched words; every setup while nothing is searched.
     */
    private function isSearched(Setup $setup): bool
    {
        return str_contains(mb_strtolower($setup->title), mb_strtolower($this->searchWords()));
    }

    /**
     * The viewer's run through the setup, or one not started yet.
     */
    private function runOf(Setup $setup): SetupRun
    {
        $actorId = (string) $this->current->actor()->getKey();
        $run = SetupRun::query()->ofActorAndSetup($actorId, $setup->key)->option();

        return $run->getOrCall(static fn (): SetupRun => SetupRun::notStarted($actorId, $setup->key));
    }

    /**
     * The line under the setup's title: when it was completed or skipped, or how far it came.
     */
    private function lineOf(Setup $setup, SetupRun $run): string
    {
        $changedOn = $run->status_changed_at->format('j M Y');
        $progress = "step {$run->stage} of {$setup->stageCount()}";
        $lastCompleted = $run->lastCompletedAt()->map(static fn ($at): string => 'last completed '.$at->format('j M Y'));

        return match ($run->status) {
            SetupRunStatus::NotStarted => 'Not started',
            SetupRunStatus::Completed => "Completed on {$changedOn}",
            SetupRunStatus::Skipped => "Skipped on {$changedOn}",
            SetupRunStatus::InProgress => "In progress · {$progress}",
            SetupRunStatus::Restarted => 'Restarted · '.$lastCompleted->getOrElse($progress),
        };
    }

    /**
     * What the viewer can do with the setup: start or continue it, and restart it once started.
     *
     * @return list<PageActionData>
     */
    private function actionsOf(Setup $setup, SetupRun $run): array
    {
        $restartHref = route('setups.update', ['setup' => $setup->key, 'change' => 'restart']);
        $restart = PageActionData::post('Restart', $restartHref);
        $start = PageActionData::visit('Start', $setup->hrefOf(1));
        $continue = PageActionData::visit('Continue', $setup->hrefOf($run->stage));

        return match ($run->status) {
            SetupRunStatus::NotStarted => [$start],
            SetupRunStatus::Completed => [$restart],
            SetupRunStatus::Skipped => [
                $start,
                $restart,
            ],
            SetupRunStatus::InProgress, SetupRunStatus::Restarted => [
                $continue,
                $restart,
            ],
        };
    }

    /**
     * The mark of the setup's row for its status.
     */
    private function markOf(SetupRunStatus $status): string|null
    {
        return match ($status) {
            SetupRunStatus::NotStarted => null,
            SetupRunStatus::Completed => 'done',
            SetupRunStatus::Skipped => 'ended',
            SetupRunStatus::InProgress, SetupRunStatus::Restarted => 'busy',
        };
    }
}
