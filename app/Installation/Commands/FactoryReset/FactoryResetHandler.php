<?php

declare(strict_types=1);

namespace App\Installation\Commands\FactoryReset;

use App\Access\Models\User;
use App\Bus\Contracts\CommandHandler;
use App\Installation\FactoryResetAccountFile;
use App\Resolvers\Access\UserResolver;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;
use Illuminate\Contracts\Session\Session;

#[Scoped(User::class, [new IdScope(new EntryValue('authentication.actor.id'))])]
final readonly class FactoryResetHandler implements CommandHandler
{
    /** @param UserResolver<User> $owner */
    public function __construct(
        private FactoryResetAccountFile $account,
        private Session $session,
        #[ResolvesAs(ModelResolver::ONE)]
        private UserResolver $owner,
    ) {}

    public function handle(FactoryResetCommand $command): void
    {
        $user = $this->owner->resolve();
        $this->account->request($user, $this->session);
    }
}
