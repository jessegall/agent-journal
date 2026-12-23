<?php

declare(strict_types=1);

namespace Domain\Integrations\Actions;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Integrations\Exceptions\ActionRefused;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\ChatOwnerAccounts;
use Domain\Profiles\Contracts\ProfilesApi;
use Domain\Profiles\ProfilesDomain;

/**
 * Says which actions an agent may use right now: those its profile allows, in the version it allowed, of a service that
 * is still connected.
 */
#[RequiresOptionalDomain(ProfilesDomain::class)]
final readonly class OfferedActionReader
{
    /**
     * The journal tool that uses an action, which a profile can refuse as a whole.
     */
    public const string TOOL = 'integration_actions_call';

    public function __construct(
        private ProfilesApi $profiles,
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
        $approved = $this->profiles->grantedValues($actorId, ActionApprovalGrant::KEY, self::TOOL);
        $read = $this->profiles->grantedValues($actorId, ReadActionsGrant::KEY, self::TOOL);
        $offers = [];

        foreach (array_unique([...$approved, ...$read]) as $text) {
            foreach ($this->offerOf($text, in_array($text, $approved, true)) as $offer) {
                $offers[$offer->reference()] = $offer;
            }
        }

        $agent = $this->actors->actorOf($actorId);

        $chatIds = $this->inboxes->findMany(InboxFilters::forActor($agent))
            ->map(static fn (InboxContract $chat): string => $chat->id)
            ->all();

        foreach ($this->ownerAccounts->usableBy($agent) as $account) {
            $helped = $account->allowsAllIn($chatIds) ? $account->offersAllowedOutright() : $account->offersToHelpers();

            foreach ($helped as $offer) {
                $offers[$offer->reference()] ??= $offer;
            }
        }

        return array_values($offers);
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

    /**
     * The action the name leads to; none when its service is gone or it changed since. One that does more than read is
     * always allowed by its owner first.
     *
     * @param  string  $text
     * @param  bool  $needsApproval
     * @return Option<OfferedAction>
     */
    private function offerOf(string $text, bool $needsApproval): Option
    {
        foreach (ActionReference::read($text) as $reference) {
            $account = IntegrationAccount::query()->described()->whereKey($reference->accountId)->option();

            return $account->flatMap(
                static fn (IntegrationAccount $found): Option => $found->offer($reference, $needsApproval),
            );
        }

        return new None();
    }
}
