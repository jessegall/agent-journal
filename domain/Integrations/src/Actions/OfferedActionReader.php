<?php

declare(strict_types=1);

namespace Domain\Integrations\Actions;

use App\Engine\Actors\ActorUserReader;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Integrations\Contracts\ActionLimit;
use Domain\Integrations\Contracts\ActionOfferSource;
use Domain\Integrations\Contracts\WorkAllowanceSource;
use Domain\Integrations\Dto\ServiceLimit;
use Domain\Integrations\Dto\TurnChats;
use Domain\Integrations\Dto\WorkAllowance;
use Domain\Integrations\Exceptions\ActionRefused;
use Domain\Integrations\Models\IntegrationChange;
use Domain\Integrations\Support\ChatOwnerAccountReader;
use Domain\Integrations\Support\TurnChatReader;

/**
 * Says which actions an agent may use right now: those of the services the owners of the chats it works for connected,
 * and those another part of the journal offers it, such as its profile.
 */
final readonly class OfferedActionReader
{
    /**
     * The journal tool that uses an action, which a profile can refuse as a whole.
     */
    public const string TOOL = 'integration_actions_call';

    public function __construct(
        private Journal $journal,
        private ChatOwnerAccountReader $ownerAccounts,
        private TurnChatReader $turns,
        private ActorUserReader $users,
        private ActorResolver $actors,
    ) {}

    /**
     * Every action the agent may use in the turn it is in.
     *
     * @param  string  $actorId
     * @return list<OfferedAction>
     */
    public function all(string $actorId): array
    {
        return $this->allIn($this->turns->chatsOf($actorId), $actorId);
    }

    /**
     * Every action the agent may use in a turn that counts for the chats, within what its profile names, or those of one
     * account alone.
     *
     * @param  TurnChats  $chats
     * @param  string  $actorId
     * @param  Option<string>  $accountId
     * @return list<OfferedAction>
     */
    private function allIn(TurnChats $chats, string $actorId, Option $accountId = new None()): array
    {
        $kept = $this->offeredIn($chats, $actorId, $accountId);

        foreach ($this->journal->extensions()->implementing(ActionLimit::class)->make() as $limit) {
            $kept = $limit->keep($actorId, $kept);
        }

        return self::listedIn($chats->limit, $kept);
    }

    /**
     * Those of the actions whose service the lists of the agent leave it, each asking first where a list says so.
     *
     * @param  ServiceLimit  $limit
     * @param  list<OfferedAction>  $offers
     * @return list<OfferedAction>
     */
    private static function listedIn(ServiceLimit $limit, array $offers): array
    {
        $kept = array_filter($offers, static fn (OfferedAction $offer): bool => $limit->allows($offer->accountId));

        return array_values(array_map(self::asListed(?, $limit), $kept));
    }

    /**
     * The action, which waits for approval when a list says so.
     */
    private static function asListed(OfferedAction $offer, ServiceLimit $limit): OfferedAction
    {
        if ($limit->asksFirst($offer->accountId)) {
            return $offer->withApproval();
        }

        return $offer;
    }

    /**
     * The actions a turn offers the agent, before anything closes some of them to it.
     *
     * @param  TurnChats  $chats
     * @param  string  $actorId
     * @param  Option<string>  $accountId
     * @return list<OfferedAction>
     */
    private function offeredIn(TurnChats $chats, string $actorId, Option $accountId = new None()): array
    {
        $offers = [];

        foreach ($this->journal->extensions()->implementing(ActionOfferSource::class)->make() as $source) {
            foreach ($source->offersTo($actorId, $chats) as $offer) {
                $offers[$offer->reference()] = $offer;
            }
        }

        $allowances = $this->allowancesFor($actorId);

        foreach ($this->ownerAccounts->actionsFor($actorId, $chats, $allowances, $accountId) as $offer) {
            $offers[$offer->reference()] ??= $offer;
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
     * The action with the name, for the turn the agent is in.
     *
     * @param  string  $actorId
     * @param  string  $reference
     * @return OfferedAction
     *
     * @throws ActionRefused when the agent may not use it, whatever the reason
     */
    public function get(string $actorId, string $reference): OfferedAction
    {
        return $this->getIn($this->turns->chatsOf($actorId), $actorId, $reference);
    }

    /**
     * The action a change was prepared with, by the chat that change stands in: its user allows it at any time, also
     * while the agent works for another chat.
     *
     * @param  IntegrationChange  $change
     * @return OfferedAction
     *
     * @throws ActionRefused when the agent may not use it, whatever the reason
     */
    public function getForChange(IntegrationChange $change): OfferedAction
    {
        $chats = $this->turns->chatsOfWork($change->actor_id, $change->inbox_id);

        return $this->getIn($chats, $change->actor_id, $change->action);
    }

    /**
     * The action with the name in a turn that counts for the chats.
     *
     * @param  TurnChats  $chats
     * @param  string  $actorId
     * @param  string  $reference
     * @return OfferedAction
     *
     * @throws ActionRefused when the agent may not use it, whatever the reason
     */
    private function getIn(TurnChats $chats, string $actorId, string $reference): OfferedAction
    {
        $accountId = ActionReference::read($reference)->map(
            static fn (ActionReference $name): string => $name->accountId,
        );

        $offer = array_find(
            $this->allIn($chats, $actorId, $accountId),
            static fn (OfferedAction $offered): bool => $offered->reference() === $reference,
        );

        return $offer ?? throw $this->refusalOf($chats, $actorId, $reference, $accountId);
    }

    /**
     * Why the action is not offered: its service is not on the list of the agent, though its chats have it, or else it is
     * not available.
     *
     * @param  TurnChats  $chats
     * @param  string  $actorId
     * @param  string  $reference
     * @param  Option<string>  $accountId
     * @return ActionRefused
     */
    private function refusalOf(
        TurnChats $chats,
        string $actorId,
        string $reference,
        Option $accountId = new None(),
    ): ActionRefused {
        foreach ($accountId->filterNot($chats->limit->allows(...)) as $id) {
            $open = $this->offeredIn($chats->narrowedTo(new ServiceLimit()), $actorId, new Some($id));

            foreach ($open as $offer) {
                if ($offer->reference() === $reference) {
                    return ActionRefused::notOnList($offer->service, $this->userNameOf($actorId));
                }
            }
        }

        return ActionRefused::unavailable();
    }

    /**
     * The name of the user the agent works for.
     */
    private function userNameOf(string $actorId): string
    {
        return $this->actors->actorOf($this->users->userIdOf($actorId))->name();
    }
}
