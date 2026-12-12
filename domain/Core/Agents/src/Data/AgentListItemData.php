<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Http\Data\ListPageItemData;
use App\Http\Enums\Icon;
use Domain\Core\Agents\Models\Agent;

/**
 * An agent as an item of its list, built from the model.
 */
final class AgentListItemData extends ListPageItemData
{
    /**
     * An agent as an item of the agents list, with its number and name.
     */
    public static function fromAgent(Agent $agent): ListPageItemData
    {
        $href = route('agents.show', $agent->id);

        return self::of($agent->id, $agent->name, Icon::Agents, $href)->withLine(
            "{$agent->driver::key()} · {$agent->model->key()}",
        );
    }
}
