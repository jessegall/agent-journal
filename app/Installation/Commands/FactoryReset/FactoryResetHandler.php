<?php

declare(strict_types=1);

namespace App\Installation\Commands\FactoryReset;

use App\Actors\Contracts\CurrentActor;
use App\Bus\Contracts\CommandHandler;
use App\Installation\FactoryResetAccountFile;
use App\Resolvers\Access\UserResolver;
use App\Support\Resolver\Attributes\Resolver;
use Illuminate\Contracts\Session\Session;

final readonly class FactoryResetHandler implements CommandHandler
{
    public function __construct(
        private FactoryResetAccountFile $account,
        private CurrentActor $actors,
        private Session $session,
        #[Resolver]
        private UserResolver $users,
    ) {}

    public function handle(FactoryResetCommand $command): void
    {
        $user = $this->users->oneById($this->actors->actor()->id)->resolve();
        $this->account->request($user, $this->session);
    }
}
