<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Drivers\Accounts\AccountChooser;
use App\Engine\Drivers\Accounts\Commands\FinishAccountLogin\FinishAccountLoginCommand;
use App\Engine\Drivers\Accounts\Commands\RecordRefusedSignIn\RecordRefusedSignInCommand;
use App\Engine\Drivers\Accounts\Commands\StartAccountLogin\StartAccountLoginCommand;
use App\Engine\Drivers\Accounts\Data\StartAccountLoginData;
use App\Engine\Drivers\Accounts\Events\AccountSignInRefused;
use App\Engine\Drivers\Accounts\Jobs\RunAccountLogin;
use App\Engine\Drivers\Accounts\LoginFileWriter;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Accounts\Resources\AccountResource;
use App\Engine\Options\Some;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RecordRefusedSignInCommand::class)]
final class RecordRefusedSignInTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_a_refused_account_takes_no_turn_until_somebody_signs_in_again(): void
    {
        $this->actor();
        $accountId = $this->codexAccount('Work');

        $this->recordEvents();
        $this->dispatch(new RecordRefusedSignInCommand($accountId));
        $this->dispatch(new RecordRefusedSignInCommand($accountId));

        $this->assertRaised(AccountSignInRefused::class);
        $this->assertFalse($this->canTakeTurn($accountId));

        $this->signInAgain($accountId);

        $this->assertTrue($this->canTakeTurn($accountId));
    }

    public function test_a_refusal_of_a_sign_in_that_was_replaced_since_leaves_the_account_usable(): void
    {
        $this->actor();
        $accountId = $this->codexAccount('Work');
        $logins = $this->app->make(LoginFileWriter::class);
        $old = $logins->lentDigestOf($accountId);

        $this->signInAgain($accountId);
        $this->dispatch(new RecordRefusedSignInCommand($accountId, $old));

        $this->assertTrue($this->canTakeTurn($accountId));

        $this->dispatch(new RecordRefusedSignInCommand($accountId, $logins->lentDigestOf($accountId)));

        $this->assertFalse($this->canTakeTurn($accountId));
    }

    public function test_a_new_agent_gets_an_account_that_is_not_refused(): void
    {
        $this->actor();
        $working = $this->codexAccount('Working');
        $refused = $this->codexAccount('Refused');

        $this->dispatch(new RecordRefusedSignInCommand($refused));

        $accounts = [$this->resourceOf($refused), $this->resourceOf($working)];

        $this->assertSame($working, $this->app->make(AccountChooser::class)->chosen([$accounts])->get()->id);
    }

    private function canTakeTurn(string $accountId): bool
    {
        return $this->app->make(AccountChooser::class)->canTakeTurn($this->resourceOf($accountId));
    }

    private function resourceOf(string $accountId): AccountResource
    {
        return Account::query()->findOrFail($accountId)->asResource();
    }

    private function signInAgain(string $accountId): void
    {
        $data = StartAccountLoginData::new(new CodexAccountProvider(), new Some($accountId));
        $login = Queue::fakeFor(fn () => $this->dispatch(new StartAccountLoginCommand($data)), [RunAccountLogin::class]);

        $this->app->make(LoginFileWriter::class)->write($login->id, new CodexAccountProvider(), '{"token":"made-up"}');
        $this->dispatch(new FinishAccountLoginCommand($login->id, true));
    }
}
