<?php

declare(strict_types=1);

namespace App\Installation\Commands\FactoryReset;

use App\Access\Models\User;
use App\Bus\Contracts\CommandHandler;
use App\Installation\FactoryResetAccountFile;
use App\Resolvers\Access\UserResolver;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;
use Illuminate\Contracts\Session\Session;

final readonly class FactoryResetHandler implements CommandHandler
{
    /** @param UserResolver<mixed> & RecordResolver<User> $owner */
    public function __construct(
        private FactoryResetAccountFile $account,
        private Session $session,
        #[Scoped([new IdScope(new EntryValue('authentication.actor.id'))])]
        private UserResolver&RecordResolver $owner,
    ) {}

    public function handle(FactoryResetCommand $command): void
    {
        $user = $this->owner->resolve();
        $this->account->request($user, $this->session);
    }
}
