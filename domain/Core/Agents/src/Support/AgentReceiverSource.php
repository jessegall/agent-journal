<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Actors\ActorUserReader;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\JournalOwners;
use App\Engine\Domains\QueryPlans\Attributes\ReadsWholeTable;
use App\Engine\Drivers\Contracts\DriverRegistry;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Dto\RecordReceiver;
use App\Http\Pages\Contracts\RecordReceiverSource;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Illuminate\Database\Eloquent\Builder;
use Override;

/**
 * Offers the main agents of the viewer; an owner of the journal gets those of every user.
 */
#[ReadsWholeTable('the list of receivers is nearly every agent, newest first', ['agents'])]
final readonly class AgentReceiverSource implements RecordReceiverSource
{
    /**
     * The most agents it offers, the newest ones.
     */
    private const int AGENT_MAXIMUM = 200;

    /**
     * The most chats whose agents a search adds, by the name of the chat.
     */
    private const int CHAT_MAXIMUM = 20;

    public function __construct(
        private InboxesApi $inboxes,
        private CurrentActor $current,
        private ActorUserReader $users,
        private JournalOwners $owners,
        private DriverRegistry $drivers,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function receivers(): array
    {
        return $this->receiversOf($this->offeredAgents(), self::AGENT_MAXIMUM);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function newestReceivers(int $maximum, Option $words = new None()): array
    {
        $agents = $this->offeredAgents();

        foreach ($words as $searched) {
            $agents->namedOrActingAs($searched, $this->actorIdsInChatsNamed($searched));
        }

        return $this->receiversOf($agents, $maximum);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function receiversAmong(array $actorIds): array
    {
        if ($actorIds === []) {
            return [];
        }

        return $this->receiversOf($this->offeredAgents()->forActorIds($actorIds), count($actorIds));
    }

    /**
     * The newest of the agents, each as a receiver.
     *
     * @param  Builder<Agent>  $agents
     * @param  int  $maximum
     * @return list<RecordReceiver>
     */
    private function receiversOf(Builder $agents, int $maximum): array
    {
        return $agents
            ->newestNumberFirst()
            ->limit($maximum)
            ->get()
            ->map(fn (Agent $agent): RecordReceiver => new RecordReceiver(
                $agent->actor_id,
                $agent->name,
                $this->drivers->markOf($agent->driver),
            ))
            ->values()
            ->all();
    }

    /**
     * Who is in the viewer's chats whose name holds the words.
     *
     * @param  string  $words
     * @return list<string>
     */
    private function actorIdsInChatsNamed(string $words): array
    {
        $filters = InboxFilters::forActor($this->current->actor())
            ->labelContains($words)
            ->withMembers()
            ->limit(self::CHAT_MAXIMUM);

        return $this->inboxes
            ->findMany($filters)
            ->flatMap(static fn (InboxContract $chat): array => $chat->memberActorIds())
            ->unique()
            ->values()
            ->all();
    }

    /**
     * The main agents the viewer may give something to.
     *
     * @return Builder<Agent>
     */
    private function offeredAgents(): Builder
    {
        $agents = Agent::query()->main()->listed();
        $viewer = $this->current->actor();

        if ($this->owners->includes($viewer)) {
            return $agents;
        }

        return $agents->ownedBy($this->users->userIdOf($viewer->actorId()));
    }
}
