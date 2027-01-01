<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Drivers\Accounts\Commands\FinishAccountLogin\FinishAccountLoginCommand;
use App\Engine\Drivers\Accounts\Commands\StartAccountLogin\StartAccountLoginCommand;
use App\Engine\Drivers\Accounts\Contracts\LoginFileWriter;
use App\Engine\Drivers\Accounts\Data\StartAccountLoginData;
use App\Engine\Drivers\Accounts\Enums\AccountLoginStatus;
use App\Engine\Drivers\Accounts\Exceptions\AccountRefused;
use App\Engine\Drivers\Accounts\Jobs\PublishAccountLogin;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Accounts\Models\AccountLogin;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use Illuminate\Support\Facades\Queue;
use RuntimeException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(FinishAccountLoginCommand::class)]
final class FinishAccountLoginTest extends EngineTestCase
{
    private const string EMAIL = 'octo@example.test';

    public function test_a_login_without_its_file_fails_and_an_ended_login_takes_no_more(): void
    {
        $login = $this->startedLogin(new CodexAccountProvider());

        $this->dispatch(new FinishAccountLoginCommand($login->id, false, new Some('Cancelled.')));

        $login->refresh();

        $this->assertSame([AccountLoginStatus::Failed, 'Cancelled.'], [$login->status, $login->failure->get()]);
        $this->expectException(AccountRefused::class);
        $this->dispatch(new FinishAccountLoginCommand($login->id, false, new Some('Again.')));
    }

    public function test_an_account_the_provider_does_not_name_is_named_after_the_provider_with_a_number(): void
    {
        config(['journal.accounts.root' => storage_path('framework/testing/accounts-'.uniqid())]);

        $provider = new ClaudeAccountProvider();
        $label = "{$provider->label()} account";
        $numberedLabel = "{$label} 2";
        $first = $this->startedLogin($provider);
        $second = $this->startedLogin($provider, false);

        $this->dispatch(new FinishAccountLoginCommand($first->id, true));
        $this->dispatch(new FinishAccountLoginCommand($second->id, true));

        $this->assertSame($label, Account::query()->findOrFail($first->id)->label);
        $this->assertSame($numberedLabel, Account::query()->findOrFail($second->id)->label);
    }

    public function test_an_account_the_provider_names_takes_that_name(): void
    {
        $login = $this->startedLogin(new CodexAccountProvider());

        $this->dispatch(new FinishAccountLoginCommand($login->id, true, new None(), new Some(self::EMAIL)));

        $this->assertSame(self::EMAIL, Account::query()->findOrFail($login->id)->label);
    }

    public function test_a_sign_in_of_an_email_already_connected_renews_that_account_and_says_so(): void
    {
        $root = storage_path('framework/testing/accounts-'.uniqid());

        config(['journal.accounts.root' => $root]);

        $first = $this->startedLogin(new CodexAccountProvider());
        $second = $this->startedLogin(new CodexAccountProvider());

        mkdir("{$root}/{$first->id}", 0777, true);
        mkdir("{$root}/{$second->id}", 0777, true);

        file_put_contents("{$root}/{$first->id}/auth.json", 'old');
        file_put_contents("{$root}/{$second->id}/auth.json", 'new');

        $this->dispatch(new FinishAccountLoginCommand($first->id, true, new None(), new Some(self::EMAIL)));
        $this->dispatch(new FinishAccountLoginCommand($second->id, true, new None(), new Some(self::EMAIL)));

        Queue::pushed(PublishAccountLogin::class)->sole()->handle($this->app->make(LoginFileWriter::class));

        $second->refresh();

        $this->assertSame(AccountLoginStatus::Failed, $second->status);
        $this->assertSame(__('core.engine.drivers.accounts.finish_login.already_connected'), $second->failure->get());
        $this->assertNull(Account::query()->find($second->id));

        $actual = file_get_contents("{$root}/{$first->id}/auth.json");

        $this->assertSame('new', $actual);
        $this->assertDirectoryDoesNotExist("{$root}/{$second->id}");
    }

    public function test_a_renewal_that_is_not_saved_keeps_the_login_the_account_had(): void
    {
        $root = storage_path('framework/testing/accounts-'.uniqid());

        config(['journal.accounts.root' => $root]);

        $first = $this->startedLogin(new CodexAccountProvider());
        $second = $this->startedLogin(new CodexAccountProvider());

        $this->writeLogin("{$root}/{$first->id}", 'old');
        $this->writeLogin("{$root}/{$second->id}", 'new');
        $this->dispatch(new FinishAccountLoginCommand($first->id, true, new None(), new Some(self::EMAIL)));

        AccountLogin::updating(static function (): void {
            throw new RuntimeException('Refused.');
        });

        $renewal = new FinishAccountLoginCommand($second->id, true, new None(), new Some(self::EMAIL));

        $this->assertThrows(fn () => $this->dispatch($renewal), RuntimeException::class);
        Queue::assertNotPushed(PublishAccountLogin::class);
        $this->assertSame('old', file_get_contents("{$root}/{$first->id}/auth.json"));
        $this->assertFileExists("{$root}/{$second->id}/auth.json");
    }

    public function test_signing_in_again_as_another_connected_account_notices_the_other_account(): void
    {
        $provider = new CodexAccountProvider();
        $first = $this->startedLogin($provider);
        $second = $this->startedLogin($provider, false);
        $this->dispatch(new FinishAccountLoginCommand($first->id, true, new None(), new Some(self::EMAIL)));
        $this->dispatch(new FinishAccountLoginCommand($second->id, true, new None(), new Some('other@example.test')));

        $data = StartAccountLoginData::new($provider, new Some($first->id));
        $renewal = $this->dispatch(new StartAccountLoginCommand($data));
        $this->dispatch(new FinishAccountLoginCommand($renewal->id, true, new None(), new Some('other@example.test')));

        $login = AccountLogin::query()->findOrFail($renewal->id);
        $this->assertSame(AccountLoginStatus::Failed, $login->status);
        Queue::assertPushed(PublishAccountLogin::class, fn (PublishAccountLogin $job): bool => $job->accountId === $second->id);
    }

    public function test_a_late_or_repeated_publication_does_not_replace_a_newer_login(): void
    {
        $root = storage_path('framework/testing/accounts-'.uniqid());

        config(['journal.accounts.root' => $root]);

        $account = $this->startedLogin(new CodexAccountProvider());
        $earlier = $this->startedLogin(new CodexAccountProvider());
        $later = $this->startedLogin(new CodexAccountProvider());

        $this->writeLogin("{$root}/{$account->id}", 'old');
        $this->dispatch(new FinishAccountLoginCommand($account->id, true, new None(), new Some(self::EMAIL)));
        $this->writeLogin("{$root}/{$later->id}", 'newest');

        $logins = $this->app->make(LoginFileWriter::class);

        new PublishAccountLogin($account->id, $later->id)->handle($logins);
        new PublishAccountLogin($account->id, $later->id)->handle($logins);
        $this->writeLogin("{$root}/{$earlier->id}", 'older');
        new PublishAccountLogin($account->id, $earlier->id)->handle($logins);

        $this->assertSame('newest', file_get_contents("{$root}/{$account->id}/auth.json"));
        $this->assertDirectoryDoesNotExist("{$root}/{$earlier->id}");
    }

    /**
     * Writes a login file as a sign-in leaves it.
     */
    private function writeLogin(string $folder, string $login): void
    {
        mkdir($folder, 0777, true);
        file_put_contents("{$folder}/auth.json", $login);
    }

    /**
     * A login of the provider, started with its job held back.
     */
    private function startedLogin(AccountProvider $provider, bool $newActor = true): AccountLogin
    {
        Queue::fake();

        $data = StartAccountLoginData::new($provider);

        if ($newActor) {
            $this->actor();
        }

        $started = $this->dispatch(new StartAccountLoginCommand($data));

        return AccountLogin::query()->findOrFail($started->id);
    }
}
