<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts;

use App\Engine\Actors\ActorUserReader;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Drivers\Accounts\Contracts\AccountContract;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Contracts\AccountsApi;
use App\Engine\Drivers\Accounts\Contracts\ProviderSource;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Illuminate\Support\Collection;

/**
 * The drivers that are there to choose: those with an account a user may use or a program on the user's own machine.
 * Every list of drivers to choose from shows these and no others.
 */
final readonly class PresentProviders
{
    /**
     * The most accounts read to name the drivers of the journal.
     */
    private const int ACCOUNT_LIMIT = 200;

    public function __construct(
        private AccountProviderRegistry $providers,
        private AccountsApi $accounts,
        private ActorUserReader $users,
        private Journal $journal,
    ) {}

    /**
     * The drivers of the user the actor works for, in the order the providers are listed; none for one without any.
     *
     * @param  string  $actorId
     * @param  Option<Collection<string, covariant AccountContract>>  $accounts
     * @return list<AccountProvider>
     */
    public function forActor(string $actorId, Option $accounts = new None()): array
    {
        $userId = $this->users->userIdOf($actorId);

        $allowed = $accounts->getOrCall(
            fn (): Collection => $this->accounts->findMany(AccountFilters::allowedFor($userId)),
        );

        $held = $allowed->map(static fn (AccountContract $account): string => $account->provider->key())
            ->values()
            ->all();

        // The other sources can only add a provider the accounts do not cover.
        if (array_diff($this->providers->keys(), $held) !== []) {
            foreach ($this->journal->extensions()->implementing(ProviderSource::class)->make() as $source) {
                array_push($held, ...$source->providerKeysOf($userId));
            }
        }

        return $this->listed($held);
    }

    /**
     * What a tool names as choices: the drivers somebody in the journal has an account for, and every driver while
     * nobody does, as a list of choices cannot be empty. It reads no user, as tools are described at every call.
     *
     * @return list<AccountProvider>
     */
    public function named(): array
    {
        $present = once(
            fn (): array => $this->listed($this->keysOf(AccountFilters::all()->limit(self::ACCOUNT_LIMIT))),
        );

        if ($present === []) {
            return $this->providers->all();
        }

        return $present;
    }

    /**
     * The keys of the providers of the accounts.
     *
     * @param  AccountFilters  $filters
     * @return list<string>
     */
    private function keysOf(AccountFilters $filters): array
    {
        return $this->accounts->findMany($filters)
            ->map(static fn (AccountContract $account): string => $account->provider->key())
            ->values()
            ->all();
    }

    /**
     * The providers with one of the keys, in the order the providers are listed.
     *
     * @param  list<string>  $keys
     * @return list<AccountProvider>
     */
    private function listed(array $keys): array
    {
        return array_values(array_filter(
            $this->providers->all(),
            static fn (AccountProvider $provider): bool => in_array($provider->key(), $keys, true),
        ));
    }
}
