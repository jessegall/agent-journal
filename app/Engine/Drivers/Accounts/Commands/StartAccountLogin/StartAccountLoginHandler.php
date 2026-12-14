<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Commands\StartAccountLogin;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\Accounts\Data\StartAccountLoginData;
use App\Engine\Drivers\Accounts\Jobs\RunAccountLogin;
use App\Engine\Drivers\Accounts\Models\AccountLogin;
use Generator;

#[Handles(StartAccountLoginCommand::class)]
final readonly class StartAccountLoginHandler extends CommandHandler
{
    /**
     * Creates the login and yields the job that runs its program.
     *
     * @param  Actor  $actor
     * @param  StartAccountLoginData  $data
     * @return Generator<int, RunAccountLogin, mixed, AccountLogin>
     */
    public function handle(Actor $actor, StartAccountLoginData $data): Generator
    {
        $login = AccountLogin::create($actor, $data);

        yield new RunAccountLogin($login->id);

        return $login;
    }
}
