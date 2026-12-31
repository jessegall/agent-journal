<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Http\Attributes\DataResolver;
use App\Http\Data\ReaderSettingData;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Chat\Support\ChatAgentReader;
use Domain\Chat\Support\ViewerSwitches;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Data\AgentSwitchesData;
use Domain\Core\Agents\Events\AgentEvent;
use Domain\Core\Agents\Models\Agent;
use Override;

/**
 * Reads the switch for starting agents as the card of started agents shows it: while the chat's agent starts none.
 *
 * @implements PageResolver<Option<ReaderSettingData>>
 */
final readonly class StartedAgentSwitchResolver implements PageResolver
{
    public function __construct(
        private ChatRequest $request,
        private ChatAgentReader $chatAgents,
        private ViewerSwitches $switches,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): Option
    {
        return $this->chatAgents->agentOf($this->request->record())
            ->flatMap($this->switches->offeredFor(...))
            ->filter(static fn (AgentSwitchesData $data): bool => ! $data->isStarting)
            ->map(static fn (AgentSwitchesData $data): ReaderSettingData => $data->starting);
    }

    /**
     * The events of the chat's agent, after which the switch is read again.
     *
     * @return list<string>
     */
    public function events(): array
    {
        $names = $this->chatAgents->agentOf($this->request->record())
            ->map(static fn (AgentContract $agent): RecordReference => RecordReference::to(Agent::class, $agent->id))
            ->map(self::broadcastNameOf(...));

        return [...$names];
    }

    /**
     * The name the events of the agent are broadcast under.
     */
    private static function broadcastNameOf(RecordReference $place): string
    {
        return DataResolver::broadcastNameAt(AgentEvent::class, $place);
    }
}
