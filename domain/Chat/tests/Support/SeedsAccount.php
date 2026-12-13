<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Support;

use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Drivers\Accounts\Commands\CreateAccount\CreateAccountCommand;
use App\Engine\Drivers\Accounts\Data\CreateAccountData;
use Illuminate\Support\Str;

/**
 * Seeds a Codex account whose login lies under the test storage.
 */
trait SeedsAccount
{
    /**
     * The id of a new account.
     */
    private function codexAccount(): string
    {
        config(['journal.accounts.root' => storage_path('framework/testing/accounts')]);

        $accountId = (string) Str::ulid();

        $data = CreateAccountData::from([
            'provider' => new CodexAccountProvider(),
            'label' => 'Work',
            'secret' => 'an-api-key',
        ]);

        $this->dispatch(new CreateAccountCommand($accountId, $data));

        return $accountId;
    }
}
