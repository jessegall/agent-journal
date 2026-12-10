<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Sessions;

use App\Agents\Commands\StartAgent\StartAgentCommand;
use App\Agents\Dtos\AgentStart;
use App\Agents\Dtos\AgentStartConfiguration;
use App\Deprecated\Drivers\DriverKey;
use App\Deprecated\Resolvers\Agents\AgentResolver;
use App\Deprecated\Sessions\Exceptions\ProfileMissing;
use App\Deprecated\Sessions\NoAgentProfileReader;
use App\Deprecated\Sessions\Support\StartProfileKey;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\TestCase;

#[TestsMachinery(NoAgentProfileReader::class)]
final class NoAgentProfileReaderTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = ['agent_stacks', 'shell_receipts', 'agent_stops'];

    public function test_an_agent_starts_with_its_chosen_driver_and_model_without_a_profile(): void
    {
        $account = $this->journal->owner()->createAccount('Work');
        $driver = DriverKey::fromString('claude');
        $configuration = new AgentStartConfiguration($driver, $account->id, 'haiku', 'low');
        $start = new AgentStart('Writer', $configuration);

        $created = $this->journal->asOwner(new StartAgentCommand($start))->get();
        $agent = AgentResolver::one($created->id)->resolve();
        $session = $agent->latestSession()->sole();

        $this->assertNull($agent->profile_key);
        $this->assertTrue($session->driver_key->equals($driver));
        $this->assertSame('haiku', $session->model);
        $this->assertNull($session->profile_revision);
    }

    public function test_no_key_names_a_profile(): void
    {
        $reader = new NoAgentProfileReader();
        $key = StartProfileKey::fromString('writer');

        $this->assertFalse($reader->has($key));
        $this->assertTrue($reader->isRevisionRetired($key, 1));
        $this->assertSame([], $reader->currentProfiles());
        $this->assertThrows(fn () => $reader->snapshotFor($key), ProfileMissing::class);
    }
}
