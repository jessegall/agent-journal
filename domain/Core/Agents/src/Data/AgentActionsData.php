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
    /**
     * Renaming the agent, putting it on another driver, then deleting it; the chat it opens is added by the domain that holds chats.
     */
    public static function fromAgent(Agent $agent): self
    {
        $rename = AgentFormFactory::rename($agent->asResource());

        return self::of([])
            ->withForm(AgentFormFactory::RENAME, $rename)
            ->withForm(__('agents.account_form.label'), AgentAccountForm::of($agent))
            ->withDelete(DeleteAgentCommand::class, $agent->id, __('agents.actions.delete_question'), __('agents.actions.deleted'));
    }
}
