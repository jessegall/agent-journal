<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\ListQuery;
use App\Engine\Setups\Dtos\Setup;
use App\Engine\Setups\Enums\SetupRunStatus;
use App\Engine\Setups\Events\SetupRunEvent;
use App\Engine\Setups\Models\SetupRun;
use App\Engine\Setups\SetupRegistry;
use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use App\Http\Data\PageNoticeData;
use App\Http\Layouts\ListPageLayout;
use App\Http\Menus\SetupMenu;
use App\Http\Screens\Attributes\Route;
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
#[Route('/settings/setups', 'settings.setups', ['auth'])]
final class SetupsIndexPage extends ListPageLayout
{
    #[Hidden, FromContainer(CurrentActor::class)]
    public CurrentActor $current;

    #[Hidden, FromContainer(SetupRegistry::class)]
    public SetupRegistry $setups;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function title(): string
    {
        return __('core.pages.settings.setups_index.title');
    }

    /**
     * {@inheritDoc}
     */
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
     * {@inheritDoc}
     */
    #[Override]
    protected function resultEvents(): array
    {
        return [
            SetupRunEvent::class,
        ];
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
        $actions = SetupMenu::actionsOf($setup, $record);
        $href = $setup->hrefOf($record->stage);
        $line = $this->lineOf($setup, $record);
        $mark = $this->markOf($record->status);

        $item = ListPageItemData::from([
            'key' => $setup->key,
            'label' => $setup->title,
            'line' => $line,
            'href' => $href,
            'icon' => Icon::Settings,
            'mark' => $mark,
            'markLabel' => $record->status->label(),
            'actions' => $actions,
        ]);

        return $item->withContextMenu(SetupMenu::markOf($setup->key));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::from([
            'icon' => Icon::Settings,
            'title' => __('core.pages.settings.setups_index.empty_notice.title'),
            'text' => __('core.pages.settings.setups_index.empty_notice.text'),
        ]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function note(): Option
    {
        return new Some(__('core.pages.settings.setups_index.note'));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function listHref(): string
    {
        return route('settings.setups');
    }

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
        return SetupMenu::runOf($setup, $this->current->actor());
    }

    /**
     * The line under the setup's title: when it was completed or skipped, or how far it came.
     */
    private function lineOf(Setup $setup, SetupRun $run): string
    {
        $changedOn = $run->status_changed_at->format('j M Y');

        $progress = __('core.pages.settings.setups_index.line_of.progress', [
            'stage' => $run->stage,
            'stage_count' => $setup->stageCount(),
        ]);

        $lastCompleted = $run->lastCompletedAt()->map(static fn ($at): string => __('core.pages.settings.setups_index.line_of.last_completed', ['format' => $at->format('j M Y')]));

        return match ($run->status) {
            SetupRunStatus::NotStarted => __('core.pages.settings.setups_index.line_of.not_started'),
            SetupRunStatus::Completed => __('core.pages.settings.setups_index.line_of.completed_on', ['changed_on' => $changedOn]),
            SetupRunStatus::Skipped => __('core.pages.settings.setups_index.line_of.skipped_on', ['changed_on' => $changedOn]),
            SetupRunStatus::InProgress => __('core.pages.settings.setups_index.line_of.in_progress', ['progress' => $progress]),
            SetupRunStatus::Restarted => __('core.pages.settings.setups_index.line_of.restarted', ['last_completed' => $lastCompleted->getOrElse($progress)]),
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
