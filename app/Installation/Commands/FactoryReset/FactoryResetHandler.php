<?php

declare(strict_types=1);

namespace App\Installation\Commands\FactoryReset;

use App\Access\Models\User;
use App\Bus\Contracts\CommandHandler;
use App\Installation\Dtos\ResetUser;
use App\Installation\FactoryResetAccountFile;
use App\Resolvers\Access\UserResolver;
use Illuminate\Contracts\Session\Session;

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
