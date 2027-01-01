<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Accounts\AccountFilters;
use App\Engine\Drivers\Accounts\Contracts\AccountContract;
use App\Engine\Drivers\Accounts\Contracts\AccountsApi;
use App\Engine\Drivers\Accounts\Providers\ProviderModels;
use App\Engine\Options\Option;
use Domain\Plugins\Data\ProjectPluginReviewData;
use Domain\Plugins\Data\ReviewConsentData;
use Domain\Plugins\Exceptions\PluginRefused;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Collection;

/**
 * Reads the accounts an actor may have a check reviewed on.
 */
#[Scoped]
final readonly class ReviewAccountReader
{
    public function __construct(private AccountsApi $accounts) {}

    /**
     * The accounts, the newest first.
     *
     * @param  string  $actorId
     * @return Collection<string, covariant AccountContract>
     */
    public function accountsFor(string $actorId): Collection
    {
        return $this->accounts->findMany(AccountFilters::readyFor($actorId));
    }

    /**
     * The account with the id; none when it is gone or the actor may not use it.
     *
     * @param  string  $accountId
     * @param  string  $actorId
     * @return Option<AccountContract>
     */
    public function accountFor(string $accountId, string $actorId): Option
    {
        return $this->accounts->findFirst(AccountFilters::readyFor($actorId)->only($accountId));
    }

    /**
     * What an owner of the journal approves; refused for anyone else, for an account they may not use, and for a model or
     * effort it does not offer.
     */
    public function consentOf(ProjectPluginReviewData $data, Actor $actor): ReviewConsentData
    {
        OwnerOnly::assert($actor);

        $account = $this->accountFor($data->account, $actor->actorId())
            ->map(static fn (AccountContract $account): ProviderModels => $account->provider->models())
            ->filter(static fn (ProviderModels $models): bool => $models->offers($data->model, $data->effort));

        if ($account->isEmpty()) {
            throw PluginRefused::unknownReviewer();
        }

        return ReviewConsentData::from([
            'accountId' => $data->account,
            'model' => $data->model,
            'effort' => $data->effort,
            'time' => $data->time,
            'grantRevision' => $data->seenRevision,
        ]);
    }
}
