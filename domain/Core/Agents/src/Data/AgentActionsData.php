<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Http\Data\PageActionData;
use App\Http\Data\RecordActionsData;
use Domain\Core\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Domain\Core\Agents\Models\Agent;

/**
 * A agent's actions, in its list item's menu, built from the model.
 */
final class AgentActionsData extends RecordActionsData
{
    private const string DELETE_LABEL = 'Delete';

    private const string DELETE_QUESTION = 'Delete this agent?';

    private const string DELETED = 'Agent deleted.';

    /**
     * Deleting the agent, once it is confirmed.
     */
    public static function fromAgent(Agent $agent): self
    {
        $delete = PageActionData::deleteThrough(
            self::DELETE_LABEL,
            DeleteAgentCommand::class,
            $agent->id,
            self::DELETE_QUESTION,
            self::DELETED,
        );

        return self::of([$delete]);
    }
}
