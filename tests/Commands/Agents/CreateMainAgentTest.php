<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\Commands\CreateMainAgent\CreateMainAgentCommand;
use App\Agents\Contracts\MainAgentConversations;
use App\Agents\Drivers\DefaultDrivers;
use App\Agents\UnavailableMainAgentConversations;
use App\Agents\Values\NewConversationStart;
use App\Exceptions\AgentConversationUnavailable;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentStartChoice;
use App\Support\ActorReference;
use App\Values\ProfileBase;
use ArrayObject;
use RuntimeException;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\TestCase;

#[TestsCommand(CreateMainAgentCommand::class)]
final class CreateMainAgentTest extends TestCase
{
    use CommitsHookRows;

    /**
     * A refused new chat must roll its agent back for real, so the test commits its rows instead of wrapping them in
     * a transaction it would join.
     */
    private const array TABLES = ['agents', 'agent_start_choices', 'project_environments'];

    public function test_an_owner_creates_a_main_agent_with_its_first_start_choice(): void
    {
        $this->journal->owner();
        $command = new CreateMainAgentCommand($this->localWorkspace(), DefaultDrivers::CODEX, 'gpt-5.5', null);

        $actor = $this->journal->runAs('Owner', $command);

        $agent = Agent::query()->findOrFail($actor->id);
        $this->assertEquals($this->localWorkspace(), $agent->workspace());
        $choice = AgentStartChoice::findFor($agent->id);
        $this->assertNotNull($choice);
        $this->assertSame(ProfileBase::mainAgent()->key, $agent->profile_key);
        $this->assertSame([DefaultDrivers::CODEX, 'gpt-5.5', null], [
            $choice->driver,
            $choice->model,
            $choice->chosenAccount(),
        ]);
    }

    public function test_a_new_chat_that_cannot_open_leaves_no_agent(): void
    {
        $this->journal->owner();
        $this->app->instance(MainAgentConversations::class, new UnavailableMainAgentConversations());
        $agents = Agent::query()->count();
        $command = new CreateMainAgentCommand(
            $this->localWorkspace(),
            DefaultDrivers::CODEX,
            'gpt-5.5',
            null,
            new NewConversationStart('medium', 'Fix the queue', 'Look at the queue worker.'),
        );

        $this->assertThrows(fn () => $this->journal->runAs('Owner', $command), AgentConversationUnavailable::class);
        $this->assertSame($agents, Agent::query()->count());
    }

    public function test_a_new_chat_opens_under_its_title_or_the_agents_name(): void
    {
        $this->journal->owner();
        $opened = new ArrayObject();
        $this->app->instance(MainAgentConversations::class, new class($opened) implements MainAgentConversations
        {
            /** @param  ArrayObject<int, string>  $opened */
            public function __construct(private ArrayObject $opened) {}

            public function open(ActorReference $agent, string $title): string
            {
                $this->opened->append($title);

                throw new RuntimeException('stop after the chat is named');
            }
        });
        $titled = new NewConversationStart('medium', 'Fix the queue', null);
        $untitled = new NewConversationStart('medium', null, null);
        $project = $this->localWorkspace();

        foreach ([$titled, $untitled] as $chat) {
            $command = new CreateMainAgentCommand($project, DefaultDrivers::CODEX, 'gpt-5.5', null, $chat);
            $this->assertThrows(fn () => $this->journal->runAs('Owner', $command), RuntimeException::class);
        }

        $this->assertSame($titled->title, $opened[0]);
        $this->assertNotSame($titled->title, $opened[1]);
        $this->assertStringStartsWith('Agent', $opened[1]);
    }
}
