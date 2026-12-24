<?php

declare(strict_types=1);

namespace Domain\Integrations\Actions;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Domains\Contracts\Journal;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Integrations\Contracts\ActionOfferSource;
use Domain\Integrations\Contracts\WorkAllowanceSource;
use Domain\Integrations\Dto\WorkAllowance;
use Domain\Integrations\Exceptions\ActionRefused;
use Domain\Integrations\Support\ChatOwnerAccounts;

/**
 * Says which actions an agent may use right now: those of the services the owners of its chats connected, and those
 * another part of the journal offers it, such as its profile.
 */
final readonly class OfferedActionReader
{
    /**
     * The journal tool that uses an action, which a profile can refuse as a whole.
     */
    public const string TOOL = 'integration_actions_call';

    public function __construct(
        private Journal $journal,
        private ChatOwnerAccounts $ownerAccounts,
        private ActorResolver $actors,
        private InboxesApi $inboxes,
    ) {}

    /**
     * Every action the agent may use.
     *
     * @param  string  $actorId
     * @return list<OfferedAction>
     */
    public function all(string $actorId): array
    {
        $offers = [];

        foreach ($this->journal->extensions()->implementing(ActionOfferSource::class)->make() as $source) {
            foreach ($source->offersTo($actorId) as $offer) {
                $offers[$offer->reference()] = $offer;
            }
        }

        $agent = $this->actors->actorOf($actorId);

        $chatIds = $this->inboxes->findMany(InboxFilters::forActor($agent))
            ->map(static fn (InboxContract $chat): string => $chat->id)
            ->values()
            ->all();

        $allowances = $this->allowancesFor($actorId);

        foreach ($this->ownerAccounts->usableBy($agent) as $service) {
            $isAllowed = $service->allowsAllIn($chatIds) || array_any($allowances, $service->isCoveredBy(...));

            $helped = $isAllowed
                ? $service->offersAllowedOutright()
                : $service->offersWithApproval();

            foreach ($helped as $offer) {
                $offers[$offer->reference()] ??= $offer;
            }
        }

        return array_values($offers);
    }

    /**
     * What is allowed for the work the agent does now.
     *
     * @param  string  $actorId
     * @return list<WorkAllowance>
     */
    private function allowancesFor(string $actorId): array
    {
        $allowances = [];

        foreach ($this->journal->extensions()->implementing(WorkAllowanceSource::class)->make() as $source) {
            array_push($allowances, ...$source->allowancesFor($actorId));
        }

        return $allowances;
    }

    /**
     * The action with the name.
     *
     * @param  string  $actorId
     * @param  string  $reference
     * @return OfferedAction
     *
     * @throws ActionRefused when the agent may not use it, whatever the reason
     */
    public function get(string $actorId, string $reference): OfferedAction
    {
        $offer = array_find(
            $this->all($actorId),
            static fn (OfferedAction $offered): bool => $offered->reference() === $reference,
        );

        return $offer ?? throw ActionRefused::unavailable();
    }
}
