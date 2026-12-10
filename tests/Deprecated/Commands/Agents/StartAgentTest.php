<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Agents;

use App\Agents\Commands\StartAgent\StartAgentCommand;
use App\Agents\Dtos\AgentStart;
use App\Agents\Dtos\AgentStartConfiguration;
use App\Drivers\DriverKey;
use App\Drivers\Exceptions\TerminalStartRefused;
use App\Resolvers\Agents\AgentResolver;
use App\Sessions\Support\StartProfileKey;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Fixtures\Profiles\TestProposal;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\TestCase;

/**
 * The owner starts an agent of the profile a new chat picked, or of none; a terminal driver is refused before anything
 * is made.
 */
#[TestsCommand(StartAgentCommand::class)]
final class StartAgentTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = ['agent_stacks', 'shell_receipts', 'agent_stops'];

    public function test_an_agent_of_the_picked_profile_starts(): void
    {
        $key = StartProfileKey::fromString('writer');
        $account = $this->journal->owner()->installProfiles()->createAccount('Work');
        $this->journal->activatedProfile(TestProposal::of(TestProposal::profile('writer')));

        $agentId = $this->journal->asOwner($this->start($account->id, $key))->get()->id;

        $this->assertTrue($key->equals(AgentResolver::option($agentId)->resolve()->get()->profile_key));
    }

    public function test_an_agent_starts_without_a_profile(): void
    {
        $account = $this->journal->owner()->installProfiles()->createAccount('Work');

        $agentId = $this->journal->asOwner($this->start($account->id, null))->get()->id;

        $this->assertNull(AgentResolver::option($agentId)->resolve()->get()->profile_key);
    }

    public function test_an_agent_of_a_terminal_driver_is_refused_before_anything_is_made(): void
    {
        $account = $this->journal->owner()->installProfiles()->createAccount('Work');
        $start = new AgentStart('Writer', new AgentStartConfiguration(DriverKey::fromString('terminal-claude'), $account->id, 'haiku', 'low'));

        $this->assertThrows(fn () => $this->journal->asOwner(new StartAgentCommand($start)), TerminalStartRefused::class);

        $this->assertDatabaseMissing('agents', ['name' => 'Writer']);
    }

    private function start(string $accountId, StartProfileKey|null $profileKey): StartAgentCommand
    {
        return new StartAgentCommand(new AgentStart('Writer', new AgentStartConfiguration(DriverKey::fromString('claude'), $accountId, 'haiku', 'low'), $profileKey));
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...parent::bootedDomains());
    }
}
