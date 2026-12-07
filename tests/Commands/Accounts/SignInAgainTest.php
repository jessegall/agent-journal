<?php

declare(strict_types=1);

namespace Tests\Commands\Accounts;

use App\Accounts\Commands\SignInAgain\SignInAgainCommand;
use App\Accounts\Enums\SignInStatus;
use App\Records\Exceptions\RecordUnavailable;
use App\Resolvers\Accounts\SignInAttemptResolver;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The owner signs a saved account in again by the method it was added with; an account that is gone is refused.
 */
#[TestsCommand(SignInAgainCommand::class)]
final class SignInAgainTest extends TestCase
{
    use RefreshHookDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['routines.enabled' => true, 'journal.accounts.agent_user' => posix_geteuid()]);

        $this->journal->owner();
    }

    public function test_the_sign_in_is_for_the_saved_account_by_its_method(): void
    {
        $account = $this->journal->createAccount('Work');

        $attempt = SignInAttemptResolver::one($this->journal->asOwner(new SignInAgainCommand($account->id))->get()->id)->resolve();

        $this->assertSame($account->id, $attempt->account_id);
        $this->assertSame($account->sign_in_method, $attempt->method);
        $this->assertSame(SignInStatus::Waiting, $attempt->status);
    }

    public function test_an_account_that_is_gone_is_refused(): void
    {
        $this->expectException(RecordUnavailable::class);

        $this->journal->asOwner(new SignInAgainCommand('01jnoaccount0000000000000'));
    }
}
