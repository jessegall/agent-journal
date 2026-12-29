<?php

declare(strict_types=1);

namespace Domain\Plans\Http;

use App\Engine\Actors\Contracts\UserReader;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Domains\FoundByAny;
use App\Engine\Domains\PageMemory;
use App\Engine\Records\Attributes\ForRecord;
use App\Engine\Records\RecordReference;
use App\Http\Attributes\DataResolver;
use Closure;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ChatAgents;
use Domain\Chat\Contracts\ChatRecordSource;
use Domain\Core\Inboxes\Events\InboxEvent;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Plans\Events\PlanEvent;
use Domain\Plans\Models\Plan;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\Eloquent\Collection;
use Override;

/**
 * The plans of the agents who call the chat home and the user's plans created in it.
 */
#[ForRecord(Plan::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
#[Scoped]
final readonly class ChatPlanSource implements ChatRecordSource
{
    public function __construct(private ChatAgents $agents, private UserReader $users, private PageMemory $page) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function recordIdsIn(string $inboxId, Closure $dockedIds): array
    {
        return $this->plansIn($inboxId)->values()->map(static fn (Plan $plan): string => $plan->id)->all();
    }

    /**
     * The plans the chat lists, with the values needed for a row.
     *
     * @param  string  $inboxId
     * @return Collection<string, Plan>
     */
    public function plansIn(string $inboxId): Collection
    {
        return $this->page->remember(self::class.'.plans.'.$inboxId, fn (): Collection => $this->readPlansIn($inboxId));
    }

    /**
     * The newest plans in the chat, ordered by when they changed.
     *
     * @param  string  $inboxId
     * @return Collection<string, Plan>
     */
    private function readPlansIn(string $inboxId): Collection
    {
        $actors = $this->agents->homeMainActorIds($inboxId);
        $users = $this->users->ids();
        $owned = Plan::query()->whereIn('main_actor_id', $actors)->select('id');
        $created = Plan::query()->where('created_in_inbox_id', $inboxId)->forActorIds($users)->select('id');
        $plans = Plan::query()->forPanelList();

        FoundByAny::keep($plans, [$owned->toBase(), $created->toBase()]);

        return $plans
            ->reorder('id', 'desc')
            ->limit(self::LIMIT)
            ->get()
            ->sortByDesc('updated_at')
            ->keyBy('id');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function arrivalEventsIn(string $inboxId): array
    {
        $chat = RecordReference::to(Inbox::class, $inboxId);
        $actors = array_map(RecordReference::toActor(...), $this->agents->homeMainActorIds($inboxId));

        return [
            DataResolver::broadcastNameAt(InboxEvent::class, $chat),
            ...DataResolver::broadcastNamesAt([PlanEvent::class], [$chat, ...$actors]),
        ];
    }
}
