<?php

declare(strict_types=1);

namespace EngineTests;

use App\Engine\Drivers\Accounts\Commands\CreateAccount\CreateAccountCommand;
use App\Engine\Drivers\Accounts\Data\CreateAccountData;
use App\Engine\Drivers\Accounts\Enums\AccountProvider;
use App\Engine\Drivers\Accounts\Exceptions\AccountRefused;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;

#[EngineTest(CreateAccountCommand::class)]
final class CreateAccountTest extends EngineTestCase
{
    private const string FOLDER = '01JAAAAAAAAAAAAAAAAAAAAAAA';

    public function test_a_held_login_becomes_an_account(): void
    {
        $root = $this->accountsRoot();
        mkdir($root.'/'.self::FOLDER, recursive: true);
        file_put_contents($root.'/'.self::FOLDER.'/.credentials.json', '{}');

        $account = $this->dispatch(new CreateAccountCommand($this->actor()->getKey(), new CreateAccountData(self::FOLDER, AccountProvider::Claude, 'Main')));

        $this->assertSame([self::FOLDER, AccountProvider::Claude], [$account->id, $account->provider]);
    }

    public function test_a_folder_without_a_login_is_refused(): void
    {
        $this->accountsRoot();
        $command = new CreateAccountCommand($this->actor()->getKey(), new CreateAccountData(self::FOLDER, AccountProvider::Codex, 'Main'));

        $this->assertThrows(fn () => $this->dispatch($command), AccountRefused::class);
    }

    private function accountsRoot(): string
    {
        $root = storage_path('framework/testing/accounts-'.uniqid());
        config(['journal.accounts.root' => $root]);

        return $root;
    }
}
