<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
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

        $item = self::of($agent->id, $agent->familyLabel(), Icon::Agents, $href);

        if ($agent->isNative()) {
            return $item->withLine(__('agents.list.native_line'));
        }

        return $item->withLine("{$agent->model->label()} · {$agent->effort->label()}");
    }
}
