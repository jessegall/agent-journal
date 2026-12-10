<?php

declare(strict_types=1);

namespace App\Deprecated\Access\Commands\CreateFirstAccount;

use App\Deprecated\Access\Commands\Support\AccessCommandHandler;
use App\Deprecated\Access\Exceptions\FirstAccountRefused;
use App\Deprecated\Access\Models\User;
use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\Commands\ProvisionActorInbox\ProvisionActorInboxCommand;
use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Resolvers\Access\UserResolver;
use App\Deprecated\Support\Resolver\Attributes\Many;
use Generator;
use Illuminate\Support\Collection;
use App\Deprecated\Access\Commands\CreateFirstAccount\CreateFirstAccountCommand;

/**
 * @deprecated
 */
#[Atomic]

/**
 * Makes the first account and its default inbox in one transaction, once no account is there yet.
 */
final readonly class CreateFirstAccountHandler extends AccessCommandHandler
{
    /**
     * @param  UserResolver<Collection<int, User>>  $users
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many]
        private UserResolver $users,

    ) {}

    /**
     * @return Generator<int, ProvisionActorInboxCommand, null, User>
     */
    public function handle(CreateFirstAccountCommand $command): Generator
    {
        if ($this->users->inIdOrder()->exists()) {
            throw FirstAccountRefused::accountExists();
        }

        $account = User::createForSetup($command->name, $command->email, $command->password);

        yield new ProvisionActorInboxCommand(ActorReference::of($account), $account->name);

        return $account;
    }
}
