<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Options\Option;
use Domain\Plugins\Data\ProjectPluginReviewData;
use Domain\Plugins\Data\ReviewConsentData;
use Domain\Plugins\Exceptions\PluginRefused;
use Illuminate\Support\Collection;

/**
 * Reads the accounts an actor may have a check reviewed on.
 */
final readonly class ReviewAccountReader
{
    /**
     * The accounts, the newest first.
     *
     * @param  string  $actorId
     * @return Collection<int, Account>
     */
    public function accountsFor(string $actorId): Collection
    {
        return Account::query()->held()->allowedFor($actorId)->newestFirst()->get()->toBase();
    }

    /**
     * The account with the id; none when it is gone or the actor may not use it.
     *
     * @param  string  $accountId
     * @param  string  $actorId
     * @return Option<Account>
     */
    public function accountFor(string $accountId, string $actorId): Option
    {
        return Account::query()->held()->allowedFor($actorId)->whereKey($accountId)->option();
    }

    /**
     * What an owner of the journal approves; refused for anyone else, for an account they may not use, and for a model or
     * effort it does not offer.
     */
    public function consentOf(ProjectPluginReviewData $data, Actor $actor): ReviewConsentData
    {
        OwnerOnly::assert($actor);

        $isOffered = $this->accountFor($data->account, $actor->actorId())
            ->map(static fn (Account $account): bool => $account->provider->findModel($data->model)->isDefined()
                && in_array($data->effort, $account->provider->effortKeys(), true))
            ->getOrElse(false);

        if (! $isOffered) {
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
