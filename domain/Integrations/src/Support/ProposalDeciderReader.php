<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Actors\UserActorType;
use App\Engine\Options\Option;
use Domain\Core\Agents\Contracts\CurrentInbox;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Integrations\Exceptions\IntegrationProposalRefused;

/**
 * Finds who decides about what the acting agent proposes: the user whose chat its work is shown in.
 */
final readonly class ProposalDeciderReader
{
    public function __construct(private CurrentInbox $current, private InboxesApi $inboxes) {}

    /**
     * The chat the proposal is shown in, whose owner decides.
     *
     * @throws IntegrationProposalRefused when no user sees the work of the agent
     */
    public function read(): InboxContract
    {
        return $this->current->shownId()
            ->flatMap(fn (string $inboxId): Option => Option::fromValue(
                $this->inboxes->findMany(InboxFilters::all()->only($inboxId))->get($inboxId),
            ))
            ->filter(static fn (InboxContract $chat): bool => new UserActorType()->includesAnyOf(
                iterator_to_array($chat->ownerActorId),
            ))
            ->getOrThrow(IntegrationProposalRefused::withoutUser());
    }
}
