<?php

declare(strict_types=1);

namespace Tests\Commands\Sessions;

use App\Agents\Exceptions\StartRefused;
use App\Sessions\Support\StartProfileKey;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Agents\AgentStackRecordResolver;
use App\Sessions\Commands\ReserveSession\ReserveSessionCommand;
use App\Sessions\Dtos\SessionOptions;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

#[TestsCommand(ReserveSessionCommand::class)]
final class ReserveSessionTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_it_freezes_the_policy_without_opening_the_stack(): void
    {
        $command = $this->reservation();
        $id = $this->journal->asSystem($command)->get()->id;
        $session = AgentSessionResolver::one($id)->resolve();
        $policy = AgentSessionResolver::one($id)->resolve()->frozen_policy->get();

        $this->assertSame($command->agentId, $session->agent_id);
        $this->assertSame($command->options->accountId, $session->account_id);
        $this->assertSame('agent', $policy->profileKey?->key);
        $this->assertNotNull($policy->profileRevision);
        $this->assertTrue(AgentStackRecordResolver::activeAuthorizedFor($session->target)->resolve()->isEmpty());
    }

    public function test_it_refuses_a_retired_profile_revision(): void
    {
        $command = $this->reservation();
        $this->journal->retireProfile(StartProfileKey::fromString('agent'));

        $this->expectException(StartRefused::class);

        $this->journal->asSystem($command);
    }

    private function reservation(): ReserveSessionCommand
    {
        $this->journal->owner()->installProfiles()->idleAgent('Writer');
        $account = $this->journal->createAccount('Start');

        return new ReserveSessionCommand(
            $this->journal->agentCalled('Writer')->id,
            new SessionOptions($account->driver, $account->id, 'haiku', 'low'),
        );
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...parent::bootedDomains());
    }
}
