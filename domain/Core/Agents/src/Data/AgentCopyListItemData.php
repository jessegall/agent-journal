<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Engine\Health\Enums\HealthUnit;
use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use Domain\Core\Agents\Enums\AgentLocation;
use Domain\Core\Agents\Http\Menus\StartedAgentMenu;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Support\AgentFactWriter;

/**
 * An agent in the list of copies, with the room its copy takes and the menu that says what keeps it.
 */
final class AgentCopyListItemData extends ListPageItemData
{
    /**
     * The agent with the size of its copy and what it is there for.
     */
    public static function fromAgent(Agent $agent): ListPageItemData
    {
        $facts = [
            HealthUnit::Bytes->write($agent->copy_bytes->getOrElse(0)),
            AgentLocation::of($agent->asResource())->label(),
            ...$agent->role,
        ];

        return self::of($agent->id, $agent->familyLabel(), Icon::Agents, route('agents.show', $agent->id))
            ->withLine(implode(AgentFactWriter::SEPARATOR, $facts))
            ->withContextMenu(StartedAgentMenu::reference($agent->id));
    }
}
