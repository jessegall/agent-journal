<?php

declare(strict_types=1);

namespace Domain\Agents\Http;

use App\Http\Data\CreationFormData;
use Domain\Agents\Resources\AgentResource;

/**
 * The forms of an agent's reader: Rename, and Delete.
 */
final readonly class AgentForms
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
        $url = route('agents.update', $agent->id);

        return CreationFormData::rename('agents.rename', $agent->name, 'name', $url);
    }

    /**
     * The form that deletes the agent.
     */
    public static function delete(AgentResource $agent): CreationFormData
    {
        $url = route('agents.remove', $agent->id);

        return CreationFormData::confirm('agents.delete', "Delete {$agent->name}", self::DELETE, $url);
    }
}
