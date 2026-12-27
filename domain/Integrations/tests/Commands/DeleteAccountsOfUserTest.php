<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use Domain\Integrations\Commands\DeleteAccountsOfUser\DeleteAccountsOfUserCommand;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DeleteAccountsOfUserCommand::class)]
final class DeleteAccountsOfUserTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_the_accounts_of_the_user_go_with_their_sign_ins_and_those_of_others_stay(): void
    {
        $secrets = $this->fakeSecrets();
        $this->fakeGithub();

        $owner = $this->actor();
        $user = $this->newActor();
        $kept = $this->connectedAccount($owner);

        $this->asActor($user, fn () => $this->connectedAccount($user));

        $this->dispatch(new DeleteAccountsOfUserCommand($user->actorId()));

        $this->assertSame([$kept->id], IntegrationAccount::query()->pluck('id')->all());
        $this->assertSame(1, $secrets->count());
    }
}
