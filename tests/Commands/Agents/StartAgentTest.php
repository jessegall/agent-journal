<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\Commands\StartAgent\StartAgentCommand;
use App\Agents\Dtos\AgentStart;
use App\Agents\Dtos\AgentStartConfiguration;
use App\Agents\Exceptions\StartRefused;
use App\Agents\Models\Agent;
use App\Drivers\DriverKey;
use App\Drivers\Exceptions\TerminalStartRefused;
use App\Resolvers\Agents\AgentResolver;
use App\Sessions\Data\ProfileBase;
use App\Sessions\Support\StartProfileKey;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\TestCase;

/**
 * The owner starts an agent of the profile a new chat picked, the main agent's by default; a profile that runs only as
 * a subagent is refused before anything is made.
 */
#[TestsCommand(StartAgentCommand::class)]
final class StartAgentTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = ['agent_stacks', 'shell_receipts', 'agent_stops'];

    public function test_an_agent_of_the_picked_profile_starts(): void
    {
        $account = $this->journal->owner()->installProfiles()->createAccount('Work');

        $agentId = $this->journal->asOwner($this->start($account->id, ProfileBase::agent()->key))->get()->id;

        $this->assertTrue(ProfileBase::agent()->key->equals(AgentResolver::option($agentId)->resolve()->get()->profile_key));
    }

    public function test_a_profile_that_runs_only_as_a_subagent_is_refused(): void
    {
        $account = $this->journal->owner()->installProfiles()->createAccount('Work');
        $key = ProfileBase::readOnlySubagent()->key;
        $this->expectExceptionObject(StartRefused::profileOnlyForSubagents($key));

        $this->journal->asOwner($this->start($account->id, $key));
    }

    public function test_an_agent_of_a_terminal_driver_is_refused_before_anything_is_made(): void
    {
        $account = $this->journal->owner()->installProfiles()->createAccount('Work');
        $start = new AgentStart('Writer', new AgentStartConfiguration(DriverKey::fromString('terminal-claude'), $account->id, 'haiku', 'low'), ProfileBase::agent()->key);

        $this->assertThrows(fn () => $this->journal->asOwner(new StartAgentCommand($start)), TerminalStartRefused::class);

        $this->assertDatabaseMissing('agents', ['name' => 'Writer']);
    }

    private function start(string $accountId, StartProfileKey $profileKey): StartAgentCommand
    {
        return new StartAgentCommand(new AgentStart('Writer', new AgentStartConfiguration(DriverKey::fromString('claude'), $accountId, 'haiku', 'low'), $profileKey));
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...parent::bootedDomains());
    }
}
