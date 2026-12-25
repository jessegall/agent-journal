<?php

declare(strict_types=1);

namespace Domain\Secrets\Tests\Listeners;

use App\Engine\Actors\Commands\DeleteUser\DeleteUserCommand;
use Domain\Secrets\Listeners\DeleteSecretsOfDeletedUser;
use Domain\Secrets\Models\Secret;
use Domain\Secrets\Tests\Support\SeedsSecrets;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(DeleteSecretsOfDeletedUser::class)]
final class DeleteSecretsOfDeletedUserTest extends EngineTestCase
{
    use SeedsSecrets;

    public function test_the_secrets_of_a_deleted_user_go_with_the_user(): void
    {
        $this->fakeSecrets();
        $this->actingOwner();

        $user = $this->newActor();
        $gone = $this->asActor($user, fn (): Secret => $this->savedSecret('of the user'));

        $this->dispatch(new DeleteUserCommand($user->id));

        $this->assertModelMissing($gone);
    }
}
