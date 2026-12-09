<?php

declare(strict_types=1);

namespace App\Access\Commands\CreateFirstAccount;

use App\Access\Commands\Support\AccessCommandHandler;
use App\Access\Exceptions\FirstAccountRefused;
use App\Access\Models\User;
use App\Actors\ActorReference;
use App\Actors\Commands\ProvisionActorInbox\ProvisionActorInboxCommand;
use App\Bus\Attributes\Atomic;
use App\Resolvers\Access\UserResolver;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use Generator;
use Illuminate\Support\Collection;

#[Atomic]

/**
 * Makes the first account and its default inbox in one transaction, once no account is there yet.
 */
final readonly class CreateFirstAccountHandler extends AccessCommandHandler
{
    /**
     * @param  UserResolver<Collection<int, User>>  $accounts
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Scoped(UserResolver::BY_ID)]
        private UserResolver $accounts,

    ) {}

    /**
     * @return Generator<int, ProvisionActorInboxCommand, null, string>
     */
    public function handle(CreateFirstAccountCommand $command): Generator
    {
        if ($this->accounts->exists()) {
            throw FirstAccountRefused::accountExists();
        }

        $account = User::createSetupOwner($command->name, $command->email, $command->password);

        yield new ProvisionActorInboxCommand(ActorReference::of($account), $account->name);

        return $account->id;
    }
}
