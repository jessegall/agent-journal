<?php

declare(strict_types=1);

namespace Domain\Terminals\Menus;

use App\Http\Data\ListPageItemData;
use App\Http\Screens\ChildScreenRegistry;
use Domain\Projects\Models\Project;
use Domain\Terminals\Dtos\StartMenuTabFrame;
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
     * An item for each tab, with its address and what it says for the project.
     *
     * @param  Project  $project
     * @return list<ListPageItemData>
     */
    public function startItemsOf(Project $project): array
    {
        $items = [];

        foreach ($this->screens->childrenOf(StartMenuTab::class) as $tab) {
            $line = $tab::startLine($project);

            $items[] = self::itemOf($tab)->withLine($line);
        }

        return $items;
    }

    /**
     * What a tab of the project shows around its own content.
     */
    public function frameOf(Project $project): StartMenuTabFrame
    {
        $tabs = $this->screens->childrenOf(StartMenuTab::class);

        return StartMenuTabFrame::from([
            'line' => "{$this->journalName} · {$project->name}",
            'tabItems' => array_map(self::itemOf(...), $tabs),
        ]);
    }

    /**
     * A tab as an item with its key, its label and its address within the journal.
     *
     * @param  class-string<StartMenuTab>  $tab
     * @return ListPageItemData
     */
    private static function itemOf(string $tab): ListPageItemData
    {
        $address = route($tab::route(), [], false);

        return ListPageItemData::of($tab::key(), $tab::label(), $tab::icon(), $address);
    }
}
