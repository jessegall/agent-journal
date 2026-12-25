<?php

declare(strict_types=1);

namespace Domain\Secrets\Tests\Commands;

use Domain\Secrets\Commands\DeleteSecretsOfUser\DeleteSecretsOfUserCommand;
use Domain\Secrets\Models\Secret;
use Domain\Secrets\Tests\Support\SeedsSecrets;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(DeleteSecretsOfUserCommand::class)]
final class DeleteSecretsOfUserTest extends EngineTestCase
{
    use SeedsSecrets;

    public function test_no_secret_of_the_user_is_left_and_those_of_others_stay(): void
    {
        $secrets = $this->fakeSecrets();

        $this->actor();

        $user = $this->newActor();
        $kept = $this->savedSecret('of another');
        $gone = $this->asActor($user, fn (): Secret => $this->savedSecret('of the user'));

        $this->dispatch(new DeleteSecretsOfUserCommand($user->id));

        $this->assertFalse(Secret::query()->forActor($user)->exists());
        $this->assertFalse($secrets->holds($gone->reference));
        $this->assertModelExists($kept);
        $this->assertTrue($secrets->holds($kept->reference));
    }
}
