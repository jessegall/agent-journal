<?php

declare(strict_types=1);

namespace Domain\Integrations\Actions;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Integrations\Contracts\ActionLimit;
use Domain\Integrations\Contracts\ActionOfferSource;
use Domain\Integrations\Contracts\WorkAllowanceSource;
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

        $kept = array_values($offers);

        foreach ($this->journal->extensions()->implementing(ActionLimit::class)->make() as $limit) {
            $kept = $limit->keep($actorId, $kept);
        }

        return $kept;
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
        $chats = $change->inbox_id
            ->map($this->turns->chatsIn(...))
            ->getOrCall(fn (): TurnChats => $this->turns->chatsOf($change->actor_id));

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

        return $offer ?? throw ActionRefused::unavailable();
    }
}
