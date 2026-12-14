<?php

declare(strict_types=1);

namespace Domain\Terminals\Menus;

use App\Http\Data\ListPageItemData;
use App\Http\Screens\ChildScreenRegistry;
use Domain\Projects\Models\Project;
use Domain\Terminals\Dtos\StartMenuTabFrame;
use Domain\Terminals\Dtos\StartSelection;
use Illuminate\Container\Attributes\Config;

/**
 * Reads the tabs the enabled domains add to the start screen: their items on it, and the bar of tabs each of them shows.
 */
final readonly class StartMenuTabReader
{
    public function __construct(
        private ChildScreenRegistry $screens,
        #[Config('app.name')]
        private string $journalName,
    ) {}

    /**
     * An item for each tab, with its address and what it says for the project and what was chosen.
     *
     * @param  Project  $project
     * @param  StartSelection  $selection
     * @return list<ListPageItemData>
     */
    public function startItemsOf(Project $project, StartSelection $selection): array
    {
        $items = [];

        foreach ($this->screens->childrenOf(StartMenuTab::class) as $tab) {
            $choice = $selection->tabChoice($tab::key());
            $line = $tab::startLine($project, $choice);

            $items[] = self::itemOf($tab, $selection)->withLine($line);
        }

        return $items;
    }

    /**
     * What a tab of the project shows around its own content, each tab of the bar keeping the start's choices.
     */
    public function frameOf(Project $project, StartSelection $selection): StartMenuTabFrame
    {
        $tabItems = [];

        foreach ($this->screens->childrenOf(StartMenuTab::class) as $tab) {
            $tabItems[] = self::itemOf($tab, $selection);
        }

        return StartMenuTabFrame::from(['line' => "{$this->journalName} · {$project->name}", 'tabItems' => $tabItems]);
    }

    /**
     * The start screen's address with the choices, which an option of a tab names to choose them.
     */
    public function startAddressOf(StartSelection $selection): string
    {
        return route('terminals.menus.start', $selection->values(), false);
    }

    /**
     * A tab as an item with its key, its label and its address within the journal, which names the start's choices.
     *
     * @param  class-string<StartMenuTab>  $tab
     * @param  StartSelection  $selection
     * @return ListPageItemData
     */
    private static function itemOf(string $tab, StartSelection $selection): ListPageItemData
    {
        $address = route($tab::route(), $selection->values(), false);

        return ListPageItemData::of($tab::key(), $tab::label(), $tab::icon(), $address);
    }
}
