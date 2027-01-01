<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Commands\RecordRefusedSignIn;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\Accounts\Contracts\LoginFileWriter;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Options\Some;

#[Handles(RecordRefusedSignInCommand::class)]
final readonly class RecordRefusedSignInHandler extends CommandHandler
{
    public function __construct(private LoginFileWriter $logins) {}

    /**
     * Marks the account until somebody signs in to it again; nothing when the refused sign-in is not the saved one.
     */
    public function handle(RecordRefusedSignInCommand $command, Account $account): Account
    {
        foreach ($command->signInDigest as $digest) {
            if (! $this->logins->lentDigestOf($account->id)->isSameAs(new Some($digest))) {
                return $account;
            }
        }

        $account->refuseSignIn();

        return $account;
    }
}
