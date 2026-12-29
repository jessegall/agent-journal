<?php

declare(strict_types=1);

namespace Domain\Terminals\Menus;

use App\Engine\Settings\InstallationName;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Contracts\ChildScreenRegistry;
use App\Http\TerminalMenus\Actions\MenuAction;
use App\Http\TerminalMenus\Data\TerminalMenuItemData;
use App\Http\TerminalMenus\Enums\MenuTarget;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Terminals\Dto\StartMenuTabFrame;
use Domain\Terminals\Dto\StartSelection;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads the tabs the enabled domains add to the start screen: their items on it, and the bar of tabs each of them shows.
 */
#[Scoped]
final readonly class StartMenuTabReader
{
    public function __construct(
        private ChildScreenRegistry $screens,
        private InstallationName $journalName,
    ) {}

    /**
     * An item for each tab, with its address and what it says for the project and what was chosen.
     *
     * @param  ProjectContract  $project
     * @param  StartSelection  $selection
     * @return list<TerminalMenuItemData>
     */
    public function startItemsOf(ProjectContract $project, StartSelection $selection): array
    {
        $items = [];

        foreach ($this->screens->childrenOf(StartMenuTab::class) as $tab) {
            $choice = $selection->tabChoice(ChildScreen::of($tab)->key);
            $line = $tab::startLine($project, $choice);

            $items[] = self::itemOf($tab, $selection, MenuTarget::Above)->withLine($line);
        }

        return $items;
    }

    /**
     * What a tab of the project shows around its own content, each tab of the bar keeping the start's choices.
     */
    public function frameOf(ProjectContract $project, StartSelection $selection): StartMenuTabFrame
    {
        $tabItems = [];

        foreach ($this->screens->childrenOf(StartMenuTab::class) as $tab) {
            $tabItems[] = self::itemOf($tab, $selection, MenuTarget::Open);
        }

        return new StartMenuTabFrame($this->lineOf($project), $tabItems);
    }

    /**
     * What stands around a tab of the project shown on its own, without the other tabs.
     */
    public function loneFrameOf(ProjectContract $project): StartMenuTabFrame
    {
        return new StartMenuTabFrame($this->lineOf($project));
    }

    /**
     * The start screen's address with the choices, which an option of a tab names to choose them.
     */
    public function startAddressOf(StartSelection $selection): string
    {
        return route('terminals.menus.start', $selection->values(), false);
    }

    /**
     * The line under a tab's title: the journal and the project.
     */
    private function lineOf(ProjectContract $project): string
    {
        return "{$this->journalName->value()} · {$project->name}";
    }

    /**
     * A tab as an item with its key, its label and its address within the journal, which names the start's choices.
     *
     * @param  class-string<StartMenuTab>  $tab
     * @param  StartSelection  $selection
     * @param  MenuTarget  $target
     * @return TerminalMenuItemData
     */
    private static function itemOf(string $tab, StartSelection $selection, MenuTarget $target): TerminalMenuItemData
    {
        $screen = ChildScreen::of($tab);
        $address = route($screen->route, $selection->values(), false);
        $tabScreen = MenuAction::fetchMenu($address, target: $target);

        return TerminalMenuItemData::of($screen->key, $screen->label())->onSelect($tabScreen);
    }
}
