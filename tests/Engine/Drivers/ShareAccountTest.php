<?php

declare(strict_types=1);

namespace Tests\Engine\Drivers;

use App\Engine\Drivers\Accounts\Commands\ShareAccount\ShareAccountCommand;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Options\Some;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ShareAccountCommand::class)]
final class ShareAccountTest extends EngineTestCase
{
    public function test_an_account_is_shared_with_one_user_and_taken_back(): void
    {
        $this->actor();

        $accountId = $this->accountId();
        $userId = $this->newActor()->actorId();

        $this->dispatch(new ShareAccountCommand($accountId, true, new Some($userId)));
        $this->assertSame([$userId], Account::query()->findOrFail($accountId)->user_ids);

        $this->dispatch(new ShareAccountCommand($accountId, false, new Some($userId)));
        $this->assertSame([], Account::query()->findOrFail($accountId)->user_ids);
    }

    public function test_an_account_is_shared_with_every_user_and_taken_back(): void
    {
        $this->actor();

        $accountId = $this->accountId();

        foreach ([true, false] as $isAllowed) {
            $this->dispatch(new ShareAccountCommand($accountId, $isAllowed));

            $this->assertSame($isAllowed, Account::query()->findOrFail($accountId)->is_for_everyone);
        }
    }

    public function test_an_account_is_shared_with_no_user_that_does_not_exist(): void
    {
        $this->actor();

        $command = new ShareAccountCommand($this->accountId(), true, new Some('01JABCDEFGHJKMNPQRSTVWXYZ0'));

        $this->assertThrows(fn () => $this->dispatch($command), ModelNotFoundException::class);
    }
}
