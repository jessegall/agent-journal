<?php

declare(strict_types=1);

namespace App\Deprecated\Accounts\Commands\OpenTerminalAccount;

use App\Deprecated\Accounts\Commands\CreateAccount\CreateAccountCommand;
use App\Deprecated\Accounts\Enums\SignInMethod;
use App\Deprecated\Accounts\Models\Account;
use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Bus\Concerns\InteractsWithBus;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Resolvers\Accounts\AccountResolver;
use App\Deprecated\Support\Data\RecordIdentity;
use App\Deprecated\Support\Resolver\Attributes\Optional;
use Generator;
use PhpOption\Option;
use App\Deprecated\Accounts\Commands\OpenTerminalAccount\OpenTerminalAccountCommand;

/**
 * Answers the driver's terminal account labelled with the host, made when the host has none yet.
 *
 * @deprecated
 */
#[Atomic]
final readonly class OpenTerminalAccountHandler implements CommandHandler
{
    use InteractsWithBus;

    /**
     * @param  AccountResolver<Option<Account>>  $account
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional]
        private AccountResolver $account,

    ) {}

    /**
     * @return Generator<int, CreateAccountCommand, mixed, Account|RecordIdentity>
     */
    public function handle(OpenTerminalAccountCommand $command): Generator
    {
        $existing = $this->account->ofDriver($command->driver)->signedInBy(SignInMethod::Terminal)->labelled($command->label)->resolve();

        if ($existing->isDefined()) {
            return $existing->get();
        }

        $create = new CreateAccountCommand($command->driver, label: $command->label, method: SignInMethod::Terminal);

        return yield from $this->childResult($create);
    }
}
