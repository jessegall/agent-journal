<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Setups\Dto\Setup;
use App\Engine\Setups\Enums\SetupRunStatus;
use App\Engine\Setups\Models\SetupRun;
use App\Engine\Setups\SetupRegistry;
use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use App\Http\Data\SetupsData;
use App\Http\Enums\IconMark;
use App\Http\Menus\Data\MenuReferenceData;
use App\Http\Menus\SetupMenu;
use App\Http\Pages\Contracts\PageResolver;
use Carbon\CarbonImmutable;
use Override;

/**
 * Every setup the journal offers, with how far the viewer came and the way to start, continue or restart it.
 *
 * @implements PageResolver<SetupsData>
 */
final readonly class SetupsDataResolver implements PageResolver
{
    public function __construct(
        private CurrentActor $current,
        private SetupRegistry $setups,
    ) {}

    /**
     * The setups in the order the journal offers them, under their heading and note.
     */
    #[Override]
    public function resolve(): SetupsData
    {
        return SetupsData::from([
            'title' => __('core.pages.settings.setups_index.title'),
            'note' => __('core.pages.settings.setups_index.note'),
            'items' => array_map($this->itemOf(...), $this->setups->all()),
        ]);
    }

    /**
     * A setup with how far the viewer came and its actions.
     */
    private function itemOf(Setup $setup): ListPageItemData
    {
        $run = SetupMenu::runOf($setup, $this->current->actor());

        $item = ListPageItemData::from([
            'key' => $setup->key,
            'label' => $setup->title,
            'line' => self::lineOf($setup, $run),
            'href' => $setup->hrefOf($run->stage),
            'icon' => Icon::Settings,
            'mark' => self::markOf($run->status),
            'markLabel' => $run->status->label(),
            'actions' => SetupMenu::leadingActionsOf($setup, $run),
        ]);

        return $item->withContextMenu(MenuReferenceData::to(SetupMenu::class, $setup->key));
    }

    /**
     * The line under the setup's title: when it was completed or skipped, or how far it came.
     */
    private static function lineOf(Setup $setup, SetupRun $run): string
    {
        $progress = __('core.pages.settings.setups_index.line_of.progress', [
            'stage' => $run->stage,
            'stage_count' => $setup->stageCount(),
        ]);

        $lastCompleted = $run->lastCompletedAt()->map(self::lastCompletedOf(...));

        return match ($run->status) {
            SetupRunStatus::NotStarted => __('core.pages.settings.setups_index.line_of.not_started'),
            SetupRunStatus::Completed => __('core.pages.settings.setups_index.line_of.completed_on', [
                'changed_on' => self::changedOn($run),
            ]),
            SetupRunStatus::Skipped => __('core.pages.settings.setups_index.line_of.skipped_on', [
                'changed_on' => self::changedOn($run),
            ]),
            SetupRunStatus::InProgress => __('core.pages.settings.setups_index.line_of.in_progress', [
                'progress' => $progress,
            ]),
            SetupRunStatus::Restarted => __('core.pages.settings.setups_index.line_of.restarted', [
                'last_completed' => $lastCompleted->getOrElse($progress),
            ]),
        };
    }

    /**
     * The day the run came to its status, as the line says it.
     */
    private static function changedOn(SetupRun $run): string
    {
        return $run->status_changed_at->format('j M Y');
    }

    /**
     * When the setup was last completed, as the line says it.
     */
    private static function lastCompletedOf(CarbonImmutable $at): string
    {
        return __('core.pages.settings.setups_index.line_of.last_completed', ['format' => $at->format('j M Y')]);
    }

    /**
     * The mark of the setup's row for its status.
     *
     * @param  SetupRunStatus  $status
     * @return Option<string>
     */
    private static function markOf(SetupRunStatus $status): Option
    {
        return match ($status) {
            SetupRunStatus::NotStarted => new None(),
            SetupRunStatus::Completed => new Some(IconMark::Done->value),
            SetupRunStatus::Skipped => new Some(IconMark::Ended->value),
            SetupRunStatus::InProgress, SetupRunStatus::Restarted => new Some(IconMark::Busy->value),
        };
    }
}
