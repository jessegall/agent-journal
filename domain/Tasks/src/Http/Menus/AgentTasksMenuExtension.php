<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Menus;

use App\Engine\Records\RecordReference;
use App\Http\Data\PageActionData;
use App\Http\Menus\Contracts\MenuExtension;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\MenuRequest;
use App\Http\Menus\RecordMenu;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Models\Agent;
use Override;

/**
 * Adds Show tasks to the menu of an agent: the tasks it works on.
 */
final readonly class AgentTasksMenuExtension implements MenuExtension
{
    public function __construct(private AgentsApi $agents) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function menuKey(): string
    {
        return RecordMenu::KEY;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(MenuData $menu, MenuRequest $request): MenuData
    {
        $record = RecordReference::findInText($request->subject)->filter(self::isAgent(...));

        foreach ($record->flatMap(fn (RecordReference $reference) => $this->agents->find($reference->id)) as $agent) {
            $action = PageActionData::visit(__('tasks.agent_tasks.show_tasks'), route('tasks.actor', $agent->actorId));

            return $menu->withGroup(MenuGroupData::ofActions('tasks', [$action]));
        }

        return $menu;
    }

    /**
     * Whether the record is an agent.
     */
    private static function isAgent(RecordReference $record): bool
    {
        return $record->isOf(Agent::class);
    }
}
