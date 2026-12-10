<?php

declare(strict_types=1);

namespace Tests\Machinery\Sessions;

use App\Agents\Commands\StartAgent\StartAgentCommand;
use App\Agents\Dtos\AgentStart;
use App\Agents\Dtos\AgentStartConfiguration;
use App\Drivers\DriverKey;
use App\Resolvers\Agents\AgentResolver;
use App\Sessions\NoAgentProfileReader;
use App\Sessions\Support\StartProfileKey;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\TestCase;

#[TestsMachinery(NoAgentProfileReader::class)]
final class DefaultAgentProfileTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = ['agent_stacks', 'shell_receipts', 'agent_stops'];

    public function test_a_main_agent_starts_with_its_chosen_driver_and_model_without_profiles(): void
    {
        $account = $this->journal->owner()->createAccount('Work');
        $driver = DriverKey::fromString('claude');
        $configuration = new AgentStartConfiguration($driver, $account->id, 'haiku', 'low');
        $profile = StartProfileKey::fromString('agent');
        $start = new AgentStart('Writer', $configuration, $profile);

        $created = $this->journal->asOwner(new StartAgentCommand($start))->get();
        $agent = AgentResolver::one($created->id)->resolve();
        $session = $agent->latestSession()->sole();

        $this->assertTrue($agent->profile_key->equals($profile));
        $this->assertTrue($session->driver_key->equals($driver));
        $this->assertSame('haiku', $session->model);
        $this->assertSame(0, $session->profile_revision);
    }
}
