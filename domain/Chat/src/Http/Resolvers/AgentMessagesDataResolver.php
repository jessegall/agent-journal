<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Enums\Icon;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Data\AgentMessagesData;
use Domain\Chat\Entries\AgentMessageStateReader;
use Domain\Chat\Entries\ChatEntryPager;
use Domain\Chat\Entries\ChatEntryReader;
use Domain\Chat\Http\Requests\AgentMessagesRequest;
use Override;

/**
 * Reads what agents write to each other, without marking any of it as read.
 */
final readonly class AgentMessagesDataResolver implements PageResolver
{
    public function __construct(
        private AgentMessagesRequest $request,
        private ActorResolver $actors,
        private ChatEntryPager $pager,
        private ChatEntryReader $entries,
        private AgentMessageStateReader $states,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): AgentMessagesData
    {
        $inbox = $this->request->record();
        $agents = array_map($this->actors->actorOf(...), $inbox->memberActorIds());
        $names = array_map(static fn (Actor $agent): string => $agent->name(), $agents);

        $reader = RecordReaderData::titled(implode(__('chat.agent_message.names_between'), $names))
            ->withIcon(Icon::Agents);

        foreach ($this->states->stateOf($inbox->id) as $state) {
            $reader = $reader->withMeta($state->label);
        }

        return new AgentMessagesData(
            $reader,
            $this->entries->listOf($inbox, $this->pager->newest($inbox)),
            __('chat.agent_message.read_only'),
        );
    }
}
