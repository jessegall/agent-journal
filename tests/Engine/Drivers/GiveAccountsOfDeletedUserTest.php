<?php

declare(strict_types=1);

namespace Tests\Engine\Drivers;

use App\Engine\Actors\Commands\DeleteUser\DeleteUserCommand;
use App\Engine\Drivers\Accounts\Commands\ShareAccount\ShareAccountCommand;
use App\Engine\Drivers\Accounts\Listeners\GiveAccountsOfDeletedUser;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Options\Some;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(GiveAccountsOfDeletedUser::class)]
final class GiveAccountsOfDeletedUserTest extends EngineTestCase
{
    public function test_the_accounts_of_a_deleted_user_go_to_the_heir_and_their_shares_end(): void
    {
        $owner = $this->actingOwner();
        $user = $this->newActor();
        $accountId = $this->asActor($user, $this->accountId(...));
        $sharedId = $this->accountId();

        $this->dispatch(new ShareAccountCommand($sharedId, true, new Some($user->id)));
        $this->dispatch(new DeleteUserCommand($user->id));

        $this->assertSame($owner->actorId(), Account::query()->findOrFail($accountId)->owner_actor_id);
        $this->assertSame([], Account::query()->findOrFail($sharedId)->user_ids);
    }
}
