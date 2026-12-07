<?php

declare(strict_types=1);

namespace App\Access\Commands\EnsureInstallationOwner;

use App\Access\Commands\Support\AccessCommandHandler;
use App\Access\Data\InstallationOwnerResult;
use App\Access\Models\User;
use App\Actors\ActorReference;
use App\Actors\Commands\ProvisionActorInbox\ProvisionActorInboxCommand;
use App\Bus\Attributes\Atomic;
use App\Resolvers\Access\UserResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Generator;
use Illuminate\Contracts\Hashing\Hasher;

// ----------[ Scopes ]----------

#[Scoped(User::class, new PredicateScope('withEmail', new Bind('email')))]

// ----------[ Attributes ]----------

#[Atomic]

/**
 * Finds or makes the owner, sets the configured password when it no longer matches, and ensures the owner's default
 * inbox in the same transaction, so a bootstrap that failed before the inbox repairs it on the next run.
 */
final readonly class EnsureInstallationOwnerHandler extends AccessCommandHandler
{
    /**
     * @param  UserResolver<User>  $existing
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        private UserResolver $existing,

        // ----------[ Dependencies ]----------

        private Hasher $hasher,

    ) {}

    /**
     * @return Generator<int, ProvisionActorInboxCommand, null, InstallationOwnerResult>
     */
    public function handle(EnsureInstallationOwnerCommand $command): Generator
    {
        $created = User::createForInstallation($command->name, $command->email, $command->password);
        $owner = $created->getOrCall(fn (): User => $this->existing->resolve());
        $wasCreated = $created->isDefined();
        $hasChangedPassword = ! $wasCreated && ! $this->hasher->check($command->password, $owner->password);

        if ($hasChangedPassword) {
            $owner->changePassword($command->password);
        }

        yield new ProvisionActorInboxCommand(ActorReference::of($owner), $owner->name);

        return new InstallationOwnerResult($owner->id, $wasCreated, $hasChangedPassword);
    }
}
