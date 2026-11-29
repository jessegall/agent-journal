<?php

declare(strict_types=1);

namespace Tests\Commands\Accounts;

use App\Accounts\Commands\SetNewChatDefaults\SetNewChatDefaultsCommand;
use App\Accounts\Enums\AccountStatus;
use App\Accounts\Exceptions\AccountUnavailable;
use App\Accounts\Exceptions\NewChatChoiceRefused;
use App\Models\Accounts\Account;
use App\Models\Accounts\ActiveAccount;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The owner chooses the account new chats start on, and its model and effort: exactly one account holds the default,
 * a signed-out account is refused it, and a model or effort its driver does not offer is refused.
 */
#[TestsCommand(SetNewChatDefaultsCommand::class)]
final class SetNewChatDefaultsTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_default_moves_to_the_chosen_account_and_its_driver_follows(): void
    {
        $this->journal->owner()->chooseActiveAccount('claude-code', 'Work')->chooseActiveAccount('claude-code', 'Home');
        [$work, $home] = [$this->accountCalled('Work'), $this->accountCalled('Home')];

        $this->journal->asOwner(new SetNewChatDefaultsCommand($work->id, true, 'sonnet', 'high'));
        $this->journal->asOwner(new SetNewChatDefaultsCommand($home->id, true, null, null));

        $this->assertSame(
            [false, 'sonnet', 'high', true, $home->id],
            [
                $work->refresh()->is_new_chat_default,
                $work->new_chat_model,
                $work->new_chat_effort,
                $home->refresh()->is_new_chat_default,
                ActiveAccount::resolveDefaultAccountIdOf('claude-code'),
            ],
        );
    }

    public function test_a_signed_out_account_and_a_choice_its_driver_does_not_offer_are_refused(): void
    {
        $this->journal->owner()->chooseActiveAccount('claude-code', 'Work');
        $work = $this->accountCalled('Work');

        $this->journal->assertRefused(
            NewChatChoiceRefused::class,
            fn () => $this->journal->asOwner(new SetNewChatDefaultsCommand($work->id, false, 'no-such-model', null)),
        );
        $this->journal->assertRefused(
            NewChatChoiceRefused::class,
            fn () => $this->journal->asOwner(new SetNewChatDefaultsCommand($work->id, false, null, 'no-such-effort')),
        );
        $work->forceFill(['status' => AccountStatus::Unauthenticated])->save();
        $this->journal->assertRefused(
            AccountUnavailable::class,
            fn () => $this->journal->asOwner(new SetNewChatDefaultsCommand($work->id, true, null, null)),
        );

        $this->assertFalse($work->refresh()->is_new_chat_default);
    }

    private function accountCalled(string $label): Account
    {
        return Account::query()->where('label', $label)->sole();
    }
}
