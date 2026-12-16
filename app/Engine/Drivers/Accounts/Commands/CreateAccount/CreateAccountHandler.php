<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Commands\CreateAccount;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\Accounts\Data\CreateAccountData;
use App\Engine\Drivers\Accounts\Dto\DefaultAccountLabel;
use App\Engine\Drivers\Accounts\Dto\LoginFilePresence;
use App\Engine\Drivers\Accounts\LoginFileWriter;
use App\Engine\Drivers\Accounts\Models\Account;

#[Handles(CreateAccountCommand::class)]
final readonly class CreateAccountHandler extends CommandHandler
{
    public function __construct(private LoginFileWriter $logins) {}

    /**
     * Writes the provider's login from the pasted secret and creates the account once its folder holds it.
     */
    public function handle(CreateAccountCommand $command, CreateAccountData $data): Account
    {
        $login = $data->provider->loginFileContentsFor($data->secret);

        $this->logins->write($command->accountId, $data->provider, $login);

        $presence = LoginFilePresence::from([
            'isHeld' => $this->logins->hasLogin($command->accountId, $data->provider),
        ]);

        $base = DefaultAccountLabel::baseOf($data->provider);

        $default = DefaultAccountLabel::from([
            'base' => $base,
            'taken' => Account::query()->labelledLike($base)->count(),
        ]);

        return Account::create($command->accountId, $presence, $default, $data);
    }
}
