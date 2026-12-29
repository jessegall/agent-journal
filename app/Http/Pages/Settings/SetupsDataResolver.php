<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Setups\Dto\Setup;
use App\Engine\Setups\Enums\SetupRunStatus;
use App\Engine\Setups\Models\SetupRun;
use App\Engine\Setups\SetupRegistry;
use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use App\Http\Data\SetupsData;
use App\Http\Enums\IconStatus;
use App\Http\Menus\Data\MenuReferenceData;
use App\Http\Menus\SetupMenu;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Support\ExtensionSetupReader;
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
        private ExtensionSetupReader $extensions,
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
            'items' => array_map($this->itemOf(...), $this->offered()),
        ]);
    }

    /**
     * The setups the viewer may open.
     *
     * @return list<Setup>
     */
    private function offered(): array
    {
        return array_values(array_filter($this->setups->all(), $this->extensions->isOffered(...)));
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
            'icon' => Icon::Todos,
            'iconStatus' => self::iconStatusOf($run->status),
            'iconStatusLabel' => $run->status->label(),
            'actions' => SetupMenu::leadingActionsOf($setup, $run),
        ]);

        return $item->withContextMenu(MenuReferenceData::to(SetupMenu::class, $setup->key));
    }

    /**
     * The line under the setup's title: whether it was completed or skipped, or how far it came.
     */
    private static function lineOf(Setup $setup, SetupRun $run): string
    {
        $progress = __('core.pages.settings.setups_index.line.progress', [
            'stage' => $run->stage,
            'stage_count' => $setup->stageCount(),
        ]);

        return match ($run->status) {
            SetupRunStatus::NotStarted => __('core.pages.settings.setups_index.line.not_started'),
            SetupRunStatus::Completed => __('core.pages.settings.setups_index.line.completed'),
            SetupRunStatus::Skipped => __('core.pages.settings.setups_index.line.skipped'),
            SetupRunStatus::InProgress => __('core.pages.settings.setups_index.line.in_progress', [
                'progress' => $progress,
            ]),
            SetupRunStatus::Restarted => __('core.pages.settings.setups_index.line.restarted', [
                'progress' => $progress,
            ]),
        };
    }

    /**
     * The state the setup's icon shows for its status.
     */
    private static function iconStatusOf(SetupRunStatus $status): IconStatus
    {
        return match ($status) {
            SetupRunStatus::NotStarted => IconStatus::Open,
            SetupRunStatus::InProgress, SetupRunStatus::Restarted => IconStatus::Working,
            SetupRunStatus::Completed => IconStatus::Done,
            SetupRunStatus::Skipped => IconStatus::Cancelled,
        };
    }
}
