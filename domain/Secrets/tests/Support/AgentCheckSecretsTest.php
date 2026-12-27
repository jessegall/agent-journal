<?php

declare(strict_types=1);

namespace Domain\Secrets\Tests\Support;

use Domain\Secrets\Support\AgentCheckSecrets;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AgentCheckSecrets::class)]
final class AgentCheckSecretsTest extends EngineTestCase
{
    use SeedsSecrets;

    public function test_a_command_names_each_secret_once_by_its_own_id(): void
    {
        $this->actor();
        $this->fakeSecrets();

        $secret = $this->savedSecret('made-up-value');
        $token = $secret->asResource()->token();

        $named = $this->domain(AgentCheckSecrets::class)->tokensIn("login '{$token}'; login '{$token}'");

        $this->assertSame([$token => $secret->id], $named);
    }
}
