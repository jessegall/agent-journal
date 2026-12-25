<?php

declare(strict_types=1);

namespace Domain\Secrets\Tests\Commands;

use App\Engine\Actors\Commands\DeleteUser\DeleteUserCommand;
use Domain\Secrets\Commands\DeleteSecretsOfUser\DeleteSecretsOfUserCommand;
use Domain\Secrets\Models\Secret;
use Domain\Secrets\Tests\Support\SeedsSecrets;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(DeleteSecretsOfUserCommand::class)]
final class DeleteSecretsOfUserTest extends EngineTestCase
{
    use SeedsSecrets;

    public function test_no_secret_of_a_deleted_user_is_left_and_those_of_others_stay(): void
    {
        $secrets = $this->fakeSecrets();
        $owner = $this->actor();
        $user = $this->newActor();

        $kept = $this->savedSecret('of the owner');
        $gone = $this->asActor($user, fn (): Secret => $this->savedSecret('of the user'));

        $owner->forceFill(['is_owner' => true])->save();

        $this->dispatch(new DeleteUserCommand($user->id));

        $this->assertFalse(Secret::query()->forActor($user)->exists());
        $this->assertFalse($secrets->holds($gone->reference));
        $this->assertModelExists($kept);
        $this->assertTrue($secrets->holds($kept->reference));
    }
}
