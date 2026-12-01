<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\Commands\StartNewAgent\StartNewAgentCommand;
use App\Agents\Contracts\AgentConversations;
use App\Agents\Drivers\DefaultDrivers;
use App\Agents\Enums\AgentPlace;
use App\Agents\Enums\ProjectAccess;
use App\Agents\UnavailableAgentConversations;
use App\Agents\Values\NewConversationStart;
use App\Exceptions\AgentConversationUnavailable;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentProjectGrant;
use App\Models\Agents\AgentStartChoice;
use App\Projects\Values\NoProject;
use App\Support\ActorReference;
use App\Values\ProfileBase;
use ArrayObject;
use RuntimeException;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\TestCase;

#[TestsCommand(StartNewAgentCommand::class)]
final class StartNewAgentTest extends TestCase
{
    use CommitsHookRows;

    /**
     * A refused new chat must roll its agent back for real, so the test commits its rows instead of wrapping them in
     * a transaction it would join.
     */
    private const array TABLES = ['agents', 'agent_start_choices', 'project_environments'];

    public function test_an_owner_starts_a_new_agent_with_its_first_start_choice(): void
    {
        $this->journal->owner();
        $command = new StartNewAgentCommand($this->localWorkspace(), DefaultDrivers::CODEX, 'gpt-5.5', null);

        $actor = $this->journal->runAs('Owner', $command);

        $agent = Agent::query()->findOrFail($actor->id);
        $this->assertEquals($this->localWorkspace(), $agent->currentWorkspace()->get());
        $choice = AgentStartChoice::findFor($agent->id);
        $this->assertNotNull($choice);
        $this->assertSame(ProfileBase::agent()->key, $agent->profile_key);
        $this->assertSame([DefaultDrivers::CODEX, 'gpt-5.5', null, null], [
            $choice->driver,
            $choice->model,
            $choice->chosenAccount(),
            $choice->effort,
        ]);
    }

    public function test_a_new_agent_made_read_only_holds_its_project_read_only(): void
    {
        $this->journal->owner();
        $command = new StartNewAgentCommand(
            $this->localWorkspace(),
            DefaultDrivers::CODEX,
            'gpt-5.5',
            null,
            access: ProjectAccess::ReadOnly,
        );

        $actor = $this->journal->runAs('Owner', $command);

        $grant = AgentProjectGrant::query()->where('agent_id', $actor->id)->sole();
        $this->assertSame(ProjectAccess::ReadOnly, $grant->access);
    }

    public function test_repeating_a_new_agent_start_without_a_project_keeps_one_agent(): void
    {
        $this->journal->owner();
        $command = new StartNewAgentCommand(new NoProject(), DefaultDrivers::CODEX, 'gpt-5.5', null);

        $first = $this->journal->run($command, 'new-chat-key');
        $repeat = $this->journal->run($command, 'new-chat-key');

        $this->assertSame($first->id, $repeat->id);
        $this->assertTrue(Agent::query()->findOrFail($first->id)->projectOwner()->isGlobal());
        $this->assertSame(1, Agent::query()->count());
    }

    public function test_a_new_agent_placed_on_the_machine_keeps_that_place_and_no_project(): void
    {
        $this->journal->owner();
        $command = new StartNewAgentCommand(
            new NoProject(),
            DefaultDrivers::CLAUDE_CODE,
            'sonnet',
            null,
            place: AgentPlace::Machine,
        );

        $actor = $this->journal->runAs('Owner', $command);

        $agent = Agent::query()->findOrFail($actor->id);
        $this->assertSame([AgentPlace::Machine, true], [$agent->place, $agent->projectOwner()->isGlobal()]);
    }

    public function test_a_new_chat_that_cannot_open_leaves_no_agent(): void
    {
        $this->journal->owner();
        $this->app->instance(AgentConversations::class, new UnavailableAgentConversations());
        $agents = Agent::query()->count();
        $command = new StartNewAgentCommand(
            new NoProject(),
            DefaultDrivers::CODEX,
            'gpt-5.5',
            null,
            new NewConversationStart('medium', 'Fix the queue'),
        );

        $this->assertThrows(fn () => $this->journal->runAs('Owner', $command), AgentConversationUnavailable::class);
        $this->assertSame($agents, Agent::query()->count());
    }

    public function test_a_new_chat_names_its_agent_and_its_chat_after_its_title_or_numbers_them(): void
    {
        $this->journal->owner();
        $opened = new ArrayObject();
        $this->app->instance(AgentConversations::class, new class($opened) implements AgentConversations
        {
            /** @param  ArrayObject<int, array{string, string}>  $opened */
            public function __construct(private ArrayObject $opened) {}

            public function open(ActorReference $agent, string $title): string
            {
                $this->opened->append([Agent::query()->findOrFail($agent->id)->name, $title]);

                throw new RuntimeException('stop after the chat is named');
            }
        });
        $titled = new NewConversationStart('medium', 'Fix the queue');
        $untitled = new NewConversationStart('medium', null);
        $project = $this->localWorkspace();

        foreach ([$titled, $untitled] as $chat) {
            $command = new StartNewAgentCommand($project, DefaultDrivers::CODEX, 'gpt-5.5', null, $chat);
            $this->assertThrows(fn () => $this->journal->runAs('Owner', $command), RuntimeException::class);
        }

        $this->assertSame([$titled->title, $titled->title], $opened[0]);
        $this->assertSame($opened[1][0], $opened[1][1]);
        $this->assertStringStartsWith('Agent', $opened[1][0]);
    }
}
