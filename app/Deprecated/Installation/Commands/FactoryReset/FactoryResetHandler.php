<?php

declare(strict_types=1);

namespace App\Deprecated\Installation\Commands\FactoryReset;

use App\Deprecated\Access\Models\User;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Installation\Dtos\ResetUser;
use App\Deprecated\Installation\FactoryResetAccountFile;
use App\Deprecated\Resolvers\Access\UserResolver;
use Illuminate\Contracts\Session\Session;
use App\Deprecated\Installation\Commands\FactoryReset\FactoryResetCommand;

/**
 * @deprecated
 */
final readonly class FactoryResetHandler implements CommandHandler
{
    /**
     * @param  UserResolver<User>  $user
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        private UserResolver $user,

        // ----------[ Dependencies ]----------

        private FactoryResetAccountFile $account,
        private Session $session,

    ) {}

    public function handle(FactoryResetCommand $command): void
    {
        $user = $this->user->byId($command->actor()->id)->resolve();

        $resetUser = ResetUser::of($user);

        $this->account->request($resetUser, $this->session);
    }
}
