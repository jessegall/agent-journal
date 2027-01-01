<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Drivers\Accounts\Contracts\LoginFileWriter;
use App\Engine\Drivers\Accounts\Models\Account;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Puts the login of a new sign-in in place of the one the account had, once that renewal is saved.
 */
final class PublishAccountLogin implements BusMessage, ShouldQueue
{
    /**
     * A sign-in somebody waits for goes to the sign-in worker.
     */
    public string $connection = 'signins';

    public int $tries = 5;

    public function __construct(
        public readonly string $accountId,
        public readonly string $loginId,
    ) {}

    /**
     * Moves the login of the sign-in to the account; a deleted account gets none.
     */
    public function handle(LoginFileWriter $logins): void
    {
        foreach (Account::findById($this->accountId) as $account) {
            $logins->renew($account->id, $this->loginId, $account->provider);
        }
    }
}
