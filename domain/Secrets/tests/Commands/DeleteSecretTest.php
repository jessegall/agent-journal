<?php

declare(strict_types=1);

namespace Domain\Secrets\Tests\Commands;

use App\Engine\Records\Exceptions\RecordMissing;
use Domain\Secrets\Commands\DeleteSecret\DeleteSecretCommand;
use Domain\Secrets\Tests\Support\SeedsSecrets;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(DeleteSecretCommand::class)]
final class DeleteSecretTest extends EngineTestCase
{
    use SeedsSecrets;

    public function test_its_owner_deletes_a_secret_with_its_value_and_nobody_else_does(): void
    {
        $secrets = $this->fakeSecrets();

        $this->actor();

        $secret = $this->savedSecret('first');

        $this->assertThrows(
            fn () => $this->asActor($this->newActor(), fn () => $this->dispatch(new DeleteSecretCommand($secret->id))),
            RecordMissing::class,
        );

        $this->assertTrue($secrets->holds($secret->reference));

        $this->dispatch(new DeleteSecretCommand($secret->id));

        $this->assertFalse($secrets->holds($secret->reference));
        $this->assertModelMissing($secret);
    }
}
