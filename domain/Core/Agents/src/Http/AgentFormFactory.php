<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http;

use App\Http\Data\CreationFormData;
use Domain\Core\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Domain\Core\Agents\Commands\UpdateAgent\UpdateAgentCommand;
use Domain\Core\Agents\Resources\AgentResource;

/**
 * The forms of an agent's reader: Rename, and Delete.
 */
final readonly class AgentFormFactory
{
    /**
     * The word on the Rename button.
     */
    public const string RENAME = 'Rename';

    /**
     * The word on the Delete button.
     */
    public const string DELETE = 'Delete';

    /**
     * The form that gives the agent another name, filled with its name.
     */
    public static function rename(AgentResource $agent): CreationFormData
    {
        return CreationFormData::renameThrough(
            'agents.rename',
            $agent->name,
            'name',
            UpdateAgentCommand::class,
            $agent->id,
        );
    }

    /**
     * The form that deletes the agent.
     */
    public static function delete(AgentResource $agent): CreationFormData
    {
        $after = route('agents.index', absolute: false);
        $notice = $agent->deletedNotice();

        return CreationFormData::deleteThrough(
            'agents.delete',
            $agent->name,
            DeleteAgentCommand::class,
            $agent->id,
            $after,
            $notice,
        );
    }
}
