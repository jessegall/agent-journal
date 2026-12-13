<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Http\Data\RecordActionsData;
use Domain\Core\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Domain\Core\Agents\Http\AgentAccountForm;
use Domain\Core\Agents\Http\AgentFormFactory;
use Domain\Core\Agents\Models\Agent;

/**
 * An agent's actions in its list item's menu and on its reader, built from the model.
 */
final class AgentActionsData extends RecordActionsData
{
    private const string DELETE_QUESTION = 'Delete this agent?';

    private const string DELETED = 'Agent deleted.';

    /**
     * Renaming the agent, putting it on another program, then deleting it.
     */
    public static function fromAgent(Agent $agent): self
    {
        $rename = AgentFormFactory::rename($agent->asResource());

        return self::of([])
            ->withPrimaryForm(AgentFormFactory::RENAME, $rename)
            ->withForm(AgentAccountForm::LABEL, AgentAccountForm::of($agent))
            ->withDelete(DeleteAgentCommand::class, $agent->id, self::DELETE_QUESTION, self::DELETED);
    }
}
