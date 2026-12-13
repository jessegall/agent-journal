<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Http\Data\RecordReaderData;
use Domain\Core\Agents\Models\Agent;

/**
 * An agent as the reader beside its list shows it, built from the model.
 */
final class AgentReaderData extends RecordReaderData
{
    private const string READER_MODEL = 'Model';

    private const string READER_EFFORT = 'Effort';

    /**
     * The agent with the model and the effort it runs on.
     */
    public static function fromAgent(Agent $agent): RecordReaderData
    {
        return self::titled($agent->name)
            ->withMeta(__('agents.from_agent.with_meta', ['number' => $agent->number]))
            ->withField(self::READER_MODEL, $agent->model->key())
            ->withField(self::READER_EFFORT, $agent->effort->key());
    }
}
