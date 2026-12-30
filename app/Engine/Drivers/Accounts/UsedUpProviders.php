<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts;

use App\Engine\Actors\ActorUserReader;
use App\Engine\Drivers\Accounts\Contracts\AccountContract;
use App\Engine\Drivers\Accounts\Contracts\AccountsApi;
use Carbon\CarbonImmutable;

/**
 * The drivers on which a user has no usage left: every account they may use there has a limit used up.
 */
final readonly class UsedUpProviders
{
    public function __construct(
        private AccountsApi $accounts,
        private ActorUserReader $users,
        private AccountChooser $chooser,
    ) {}

    /**
     * When each used up driver of the user the actor works for has usage again, by its key.
     *
     * @param  string  $actorId
     * @return array<string, CarbonImmutable>
     */
    public function until(string $actorId): array
    {
        $filters = AccountFilters::allowedFor($this->users->userIdOf($actorId));

        $byProvider = $this->accounts->findMany($filters)
            ->groupBy(static fn (AccountContract $account): string => $account->provider->key());

        $until = [];

        foreach ($byProvider as $key => $accounts) {
            if ($accounts->contains($this->chooser->hasUsageLeft(...))) {
                continue;
            }

            $freeAt = $accounts->map(static fn (AccountContract $account): CarbonImmutable => $account->freeAt());

            $until[$key] = $freeAt->min();
        }

        return $until;
    }
}
