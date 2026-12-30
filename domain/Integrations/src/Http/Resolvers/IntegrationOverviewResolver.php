<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Resolvers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\ModelQuery;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Engine\SignIns\Data\SavedKeyLinkData;
use App\Engine\SignIns\SavedKeyReader;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Pages\Contracts\PlacedResolver;
use Domain\Integrations\Data\IntegrationActionLineData;
use Domain\Integrations\Data\IntegrationDefinitionData;
use Domain\Integrations\Data\IntegrationOverviewData;
use Domain\Integrations\Http\Requests\IntegrationRequest;
use Domain\Integrations\Http\Support\IntegrationCallReader;
use Domain\Integrations\Http\Support\IntegrationHistoryReader;
use Domain\Integrations\Models\DescribedService;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\IntegrationCall;
use Domain\Integrations\Policies\IntegrationAccountPolicy;
use Illuminate\Support\Carbon;
use Override;

/**
 * Reads what the page of a described integration shows.
 *
 * @implements PageResolver<Option<IntegrationOverviewData>>
 */
final readonly class IntegrationOverviewResolver implements PageResolver, PlacedResolver
{
    /**
     * How many of the last calls stand on the page.
     */
    private const int SHOWN_CALLS = 3;

    public function __construct(
        private IntegrationRequest $request,
        private IntegrationHistoryReader $history,
        private IntegrationCallReader $calls,
        private SavedKeyReader $keys,
        private IntegrationAccountPolicy $policy,
        private CurrentActor $current,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function place(): RecordReference
    {
        return RecordReference::of($this->request->account());
    }

    /**
     * The integration; none for one whose service has a file in the journal.
     *
     * @return Option<IntegrationOverviewData>
     */
    #[Override]
    public function resolve(): Option
    {
        $account = $this->request->account();

        return Option::fromValue($account->describedService)->map($this->overviewOf(...));
    }

    /**
     * What the integration offers now, its history and its last calls.
     */
    private function overviewOf(DescribedService $service): IntegrationOverviewData
    {
        $account = $service->account;
        $definition = $service->definition;

        $refusedAt = $account->sign_in_refused_at->map(static fn (string $at): string => (
            Carbon::parse($at)->toIso8601String()
        ));

        $calls = $this->visibleCallsOf($account);
        $shown = $calls->clone()->limit(self::SHOWN_CALLS)->get()->toBase();
        $callCount = $calls->count();

        return new IntegrationOverviewData(
            state: $account->readiness()->label(),
            refusal: $refusedAt->map(static fn (): string => __('integrations.overview.refused', [
                'sign_in' => $definition->signInLabel(),
            ])),
            refusedAt: $refusedAt,
            address: $definition->destination,
            signIn: self::signInOf($account, $definition),
            signInKey: $this->keyOf($account),
            actions: array_values(IntegrationActionLineData::collect($definition->actions)),
            versions: $this->history->linesOf($service),
            versionCount: $service->countVersions(),
            calls: $this->calls->linesOf($shown),
            callCount: $callCount,
            callsHref: route('integrations.calls', $account->id),
        );
    }

    /**
     * What the integration signs in with: the saved key, or else the way the service itself signs in.
     */
    private static function signInOf(IntegrationAccount $account, IntegrationDefinitionData $definition): string
    {
        if ($account->key_token->isDefined()) {
            return __('integrations.overview.secret');
        }

        return $definition->signInLabel();
    }

    /**
     * The saved key the integration signs in with, for its owner, who alone can open it.
     *
     * @param  IntegrationAccount  $account
     * @return Option<SavedKeyLinkData>
     */
    private function keyOf(IntegrationAccount $account): Option
    {
        $ownerId = $account->owner_actor_id;

        if (! $account->isOwnedBy($this->current->actor())) {
            return new None();
        }

        return Option::fromOption($account->key_token)->flatMap($this->keys->linkTo(?, $ownerId));
    }

    /**
     * The calls of the integration, for who may read it; none for anyone else.
     *
     * @param  IntegrationAccount  $account
     * @return ModelQuery<IntegrationCall>
     */
    private function visibleCallsOf(IntegrationAccount $account): ModelQuery
    {
        $calls = $this->calls->callsOf($account);

        if ($this->policy->view($this->current->actor(), $account)) {
            return $calls;
        }

        return $calls->whereKey([]);
    }
}
