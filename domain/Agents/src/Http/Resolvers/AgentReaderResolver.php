<?php

declare(strict_types=1);

namespace Domain\Agents\Http\Resolvers;

use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Agents\Http\Requests\AgentRequest;

/**
 * The agent the address names, as the reader beside the list shows it.
 *
 * @implements PageResolver<RecordReaderData>
 */
final readonly class AgentReaderResolver implements PageResolver
{
    private const string DRIVER_LABEL = 'Driver';

    private const string MODEL_LABEL = 'Model';

    private const string ACTOR_LABEL = 'Actor';

    public function __construct(private AgentRequest $request) {}

    /**
     * The agent's reader.
     */
    public function resolve(): RecordReaderData
    {
        $agent = $this->request->agent();

        return RecordReaderData::titled("Agent {$agent->number}")
            ->withSubtitle($agent->name)
            ->withField(self::DRIVER_LABEL, $agent->driver)
            ->withField(self::MODEL_LABEL, $agent->model)
            ->withField(self::ACTOR_LABEL, $agent->actor_id);
    }
}
