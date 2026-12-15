<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Drivers\Accounts\Commands\FinishAccountLogin\FinishAccountLoginCommand;
use App\Engine\Drivers\Accounts\Commands\StartAccountLogin\StartAccountLoginCommand;
use App\Engine\Drivers\Accounts\Data\StartAccountLoginData;
use App\Engine\Drivers\Accounts\Enums\AccountLoginStatus;
use App\Engine\Drivers\Accounts\Exceptions\AccountRefused;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Accounts\Models\AccountLogin;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Illuminate\Support\Facades\Queue;
use PhpOption\None;
use PhpOption\Some;

#[CommandTest(FinishAccountLoginCommand::class)]
final class FinishAccountLoginTest extends EngineTestCase
{
    private const string EMAIL = 'octo@example.test';

    public function test_a_login_without_its_file_fails_and_an_ended_login_takes_no_more(): void
    {
        $login = $this->startedLogin(new CodexAccountProvider());

        $this->dispatch(new FinishAccountLoginCommand($login->id, false, 'Cancelled.', None::create()));

        $login->refresh();

        $this->assertSame([AccountLoginStatus::Failed, 'Cancelled.'], [$login->status, $login->failure->get()]);
        $this->expectException(AccountRefused::class);
        $this->dispatch(new FinishAccountLoginCommand($login->id, false, 'Again.', None::create()));
    }

    public function test_an_account_the_provider_does_not_name_is_named_after_the_provider_with_a_number(): void
    {
        config(['journal.accounts.root' => storage_path('framework/testing/accounts-'.uniqid())]);

        $provider = new ClaudeAccountProvider();
        $label = "{$provider->label()} account";
        $numberedLabel = "{$label} 2";
        $first = $this->startedLogin($provider);
        $second = $this->startedLogin($provider);

        $this->dispatch(new FinishAccountLoginCommand($first->id, true, '', None::create()));
        $this->dispatch(new FinishAccountLoginCommand($second->id, true, '', None::create()));

        $this->assertSame($label, Account::query()->findOrFail($first->id)->label);
        $this->assertSame($numberedLabel, Account::query()->findOrFail($second->id)->label);
    }

    public function test_an_account_the_provider_names_takes_that_name(): void
    {
        $login = $this->startedLogin(new CodexAccountProvider());

        $this->dispatch(new FinishAccountLoginCommand($login->id, true, '', new Some(self::EMAIL)));

        $this->assertSame(self::EMAIL, Account::query()->findOrFail($login->id)->label);
    }

    /**
     * A login of the provider, started with its job held back.
     */
    private function startedLogin(AccountProvider $provider): AccountLogin
    {
        Queue::fake();

        $data = new StartAccountLoginData($provider);

        $this->actor();

        $started = $this->dispatch(new StartAccountLoginCommand($data));

        return AccountLogin::query()->findOrFail($started->id);
    }
}
