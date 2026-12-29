<?php

declare(strict_types=1);

namespace Domain\Secrets\Tests\Commands;

use App\Engine\Records\Exceptions\RecordMissing;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Secrets\Commands\DeleteSecret\DeleteSecretCommand;
use Domain\Secrets\Tests\Support\SeedsSecrets;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DeleteSecretCommand::class)]
final class DeleteSecretTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsSecrets;

    public function test_a_user_deletes_a_secret_with_its_value_and_an_agent_does_not(): void
    {
        $secrets = $this->fakeSecrets();

        $this->actor();

        $secret = $this->savedSecret('first');

        $this->assertThrows(
            fn () => $this->asActor($this->agentActor(), fn () => $this->dispatch(new DeleteSecretCommand($secret->id))),
            RecordMissing::class,
        );

        $this->assertTrue($secrets->holds($secret->reference));

        $this->dispatch(new DeleteSecretCommand($secret->id));

        $this->assertFalse($secrets->holds($secret->reference));
        $this->assertModelMissing($secret);
    }
}
