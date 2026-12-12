<?php

declare(strict_types=1);

namespace EngineTests;

use App\Engine\Drivers\Accounts\Commands\CreateAccount\CreateAccountCommand;
use App\Engine\Drivers\Accounts\Data\CreateAccountData;
use App\Engine\Drivers\Accounts\Providers\ClaudeAccountProvider;
use App\Engine\Drivers\Accounts\Providers\CodexAccountProvider;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;

#[EngineTest(CreateAccountCommand::class)]
final class CreateAccountTest extends EngineTestCase
{
    private const string FOLDER = '01JAAAAAAAAAAAAAAAAAAAAAAA';

    public function test_a_pasted_setup_token_becomes_a_claude_account_with_its_login(): void
    {
        $root = $this->accountsRoot();
        $data = new CreateAccountData(new ClaudeAccountProvider(), 'Main', 'a-setup-token');

        $account = $this->dispatch(new CreateAccountCommand(self::FOLDER, $data));

        $this->assertEquals([self::FOLDER, new ClaudeAccountProvider()], [$account->id, $account->provider]);
        $login = json_decode((string) file_get_contents("{$root}/".self::FOLDER.'/.credentials.json'), true);
        $this->assertSame('a-setup-token', $login['claudeAiOauth']['accessToken']);
    }

    public function test_a_pasted_api_key_becomes_a_codex_account_with_its_login(): void
    {
        $root = $this->accountsRoot();
        $data = new CreateAccountData(new CodexAccountProvider(), 'Work', 'an-api-key');

        $this->dispatch(new CreateAccountCommand(self::FOLDER, $data));

        $login = json_decode((string) file_get_contents("{$root}/".self::FOLDER.'/auth.json'), true);
        $this->assertSame(['OPENAI_API_KEY' => 'an-api-key'], $login);
    }

    private function accountsRoot(): string
    {
        $root = storage_path('framework/testing/accounts-'.uniqid());
        config(['journal.accounts.root' => $root]);

        return $root;
    }
}
