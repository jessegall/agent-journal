<?php

declare(strict_types=1);

namespace App\Deprecated\Access\Commands\EnsureInstallationOwner;

use App\Deprecated\Access\Commands\Support\AccessCommandHandler;
use App\Deprecated\Access\Data\InstallationOwnerResult;
use App\Deprecated\Access\Models\User;
use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\Commands\ProvisionActorInbox\ProvisionActorInboxCommand;
use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Resolvers\Access\UserResolver;
use App\Deprecated\Support\Resolver\Attributes\Optional;
use Generator;
use Illuminate\Contracts\Hashing\Hasher;
use PhpOption\Option;
use App\Deprecated\Access\Commands\EnsureInstallationOwner\EnsureInstallationOwnerCommand;

/**
 * @deprecated
 */
#[Atomic]

/**
 * Finds or makes the owner, sets the configured password when it no longer matches, and ensures the owner's default
 * inbox in the same transaction, so a bootstrap that failed before the inbox repairs it on the next run.
 */
final readonly class EnsureInstallationOwnerHandler extends AccessCommandHandler
{
    /**
     * @param  UserResolver<Option<User>>  $user
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional]
        private UserResolver $user,

        // ----------[ Dependencies ]----------

        private Hasher $hasher,

    ) {}

    /**
     * @return Generator<int, ProvisionActorInboxCommand, null, InstallationOwnerResult>
     */
    public function handle(EnsureInstallationOwnerCommand $command): Generator
    {
        $password = $command->password;

        $existing = $this->user->withEmail($command->email)->resolve();

        $owner = $existing->getOrCall(fn (): User => User::createForInstallation($command->name, $command->email, $password));
        $wasCreated = $existing->isEmpty();
        $hasChangedPassword = ! $wasCreated && ! $this->hasher->check($password, $owner->password);

        if ($hasChangedPassword) {
            $owner->changePassword($password);
        }

        yield new ProvisionActorInboxCommand(ActorReference::of($owner), $owner->name);

        return new InstallationOwnerResult($owner->id, $wasCreated, $hasChangedPassword);
    }
}
