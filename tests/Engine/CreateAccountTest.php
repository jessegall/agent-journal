<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Drivers\Accounts\Commands\CreateAccount\CreateAccountCommand;
use App\Engine\Drivers\Accounts\Data\CreateAccountData;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;

#[CommandTest(CreateAccountCommand::class)]
final class CreateAccountTest extends EngineTestCase
{
    private const string FOLDER = '01JAAAAAAAAAAAAAAAAAAAAAAA';

    private const string SECOND_FOLDER = '01JBBBBBBBBBBBBBBBBBBBBBBB';

    public function test_a_pasted_setup_token_becomes_a_claude_account_with_its_login(): void
    {
        $root = $this->accountsRoot();

        $data = CreateAccountData::from([
            'provider' => new ClaudeAccountProvider(),
            'label' => 'Main',
            'secret' => 'a-setup-token',
        ]);

        $account = $this->dispatch(new CreateAccountCommand(self::FOLDER, $data));

        $this->assertEquals([self::FOLDER, new ClaudeAccountProvider()], [$account->id, $account->provider]);

        $login = json_decode((string) file_get_contents("{$root}/".self::FOLDER.'/.credentials.json'), true);

        $this->assertSame('a-setup-token', $login['claudeAiOauth']['accessToken']);
    }

    public function test_a_pasted_api_key_becomes_a_codex_account_with_its_login(): void
    {
        $root = $this->accountsRoot();

        $data = CreateAccountData::from([
            'provider' => new CodexAccountProvider(),
            'label' => 'Work',
            'secret' => 'an-api-key',
        ]);

        $this->dispatch(new CreateAccountCommand(self::FOLDER, $data));

        $login = json_decode((string) file_get_contents("{$root}/".self::FOLDER.'/auth.json'), true);

        $this->assertSame(['OPENAI_API_KEY' => 'an-api-key'], $login);
    }

    public function test_an_account_given_no_label_takes_its_provider_s_next_default_label(): void
    {
        $this->accountsRoot();

        $provider = new ClaudeAccountProvider();

        $firstData = CreateAccountData::from([
            'provider' => $provider->key(),
            'secret' => 'a-setup-token',
        ]);

        $secondData = CreateAccountData::from([
            'provider' => $provider->key(),
            'secret' => 'another-setup-token',
        ]);

        $firstAccount = $this->dispatch(new CreateAccountCommand(self::FOLDER, $firstData));
        $secondAccount = $this->dispatch(new CreateAccountCommand(self::SECOND_FOLDER, $secondData));

        $label = __('core.engine.drivers.accounts.next_default_label.label', ['label' => $provider->label()]);

        $this->assertSame($label, $firstAccount->label);
        $this->assertStringStartsWith($label, $secondAccount->label);
        $this->assertStringEndsWith('2', $secondAccount->label);
    }

    private function accountsRoot(): string
    {
        $root = storage_path('framework/testing/accounts-'.uniqid());

        config(['journal.accounts.root' => $root]);

        return $root;
    }
}
