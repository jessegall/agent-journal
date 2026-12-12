<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Http\Data\RecordReaderData;
use Domain\Core\Agents\Http\AgentFormFactory;
use Domain\Core\Agents\Models\Agent;

/**
 * An agent as the reader beside its list shows it, built from the model.
 */
final class AgentReaderData extends RecordReaderData
{
    private const string READER_DRIVER = 'Driver';

    private const string READER_MODEL = 'Model';

    private const string READER_EFFORT = 'Effort';

    /**
     * The agent with its driver, its model and the actor it is the profile of.
     */
    public static function fromAgent(Agent $agent): RecordReaderData
    {
        $resource = $agent->asResource();

        return self::titled($agent->name)
            ->withMeta("Agent {$agent->number}")
            ->withField(self::READER_DRIVER, $agent->driver::key())
            ->withField(self::READER_MODEL, $agent->model->key())
            ->withField(self::READER_EFFORT, $agent->effort->key())
            ->withPrimaryFormAction(AgentFormFactory::RENAME, AgentFormFactory::rename($resource))
            ->withSecondaryFormAction(AgentFormFactory::DELETE, AgentFormFactory::delete($resource));
    }
}
