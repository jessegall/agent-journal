<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts;

use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Override;

/**
 * Which of the accounts to read.
 *
 * @extends ResourceFilters<Account>
 */
final readonly class AccountFilters extends ResourceFilters
{
    /**
     * The newest first.
     */
    #[Override]
    protected function inDefaultOrder(): static
    {
        return $this->inOrder(static fn (ModelQuery $query): ModelQuery => $query->newestFirst());
    }

    /**
     * The accounts the actor may run agents on, the local ones too.
     */
    public static function allowedFor(string $actorId): self
    {
        return self::all()->whereBounded(static fn (ModelQuery $query): ModelQuery => $query->allowedFor($actorId));
    }

    /**
     * The logins the journal holds that the actor may run agents on.
     */
    public static function readyFor(string $actorId): self
    {
        return self::all()->whereBounded(static fn (ModelQuery $query): ModelQuery => $query->readyFor($actorId));
    }

    /**
     * The provider's logins the journal holds that an agent of the actor may run on, beside the one it has already.
     *
     * @param  AccountProvider  $provider
     * @param  string  $actorId
     * @param  Option<string>  $currentId
     * @return self
     */
    public static function offeredTo(AccountProvider $provider, string $actorId, Option $currentId = new None()): self
    {
        return self::all()->whereBounded(
            static fn (ModelQuery $query): ModelQuery => $query->offeredTo($provider, [$actorId], $currentId),
        );
    }

    /**
     * The actor's local account of the provider.
     */
    public static function localOf(string $actorId, AccountProvider $provider): self
    {
        return self::all()->whereBounded(
            static fn (ModelQuery $query): ModelQuery => $query->localOf($actorId, $provider),
        );
    }

    /**
     * The accounts the actor may run the provider's driver on: their local one, and those the journal holds for it.
     */
    public static function usableBy(string $actorId, AccountProvider $provider): self
    {
        return self::all()->whereBounded(
            static fn (ModelQuery $query): ModelQuery => $query->usableBy($actorId, $provider),
        );
    }
}
