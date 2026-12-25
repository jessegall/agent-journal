<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Listeners;

use App\Engine\Actors\Commands\DeleteUser\DeleteUserCommand;
use Domain\Integrations\Listeners\DeleteAccountsOfDeletedUser;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(DeleteAccountsOfDeletedUser::class)]
final class DeleteAccountsOfDeletedUserTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_the_accounts_of_a_deleted_user_go_with_their_sign_ins_and_those_of_others_stay(): void
    {
        $secrets = $this->fakeSecrets();
        $this->fakeGithub();

        $owner = $this->actingOwner();
        $user = $this->newActor();

        $kept = $this->connectedAccount($owner);
        $this->asActor($user, fn () => $this->connectedAccount($user));

        $this->assertSame(2, $secrets->count());

        $this->dispatch(new DeleteUserCommand($user->id));

        $this->assertSame([$kept->id], IntegrationAccount::query()->pluck('id')->all());
        $this->assertSame(1, $secrets->count());
    }
}
