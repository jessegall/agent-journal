<?php

declare(strict_types=1);

namespace Tests\Integrations;

use App\Engine\Bus\Exceptions\CommandRefusedByState;
use App\Engine\Drivers\Contracts\ToolIndex;
use App\Engine\Options\Some;
use App\Engine\States\Contracts\KnownFrameReader;
use App\Mcp\CommandTool;
use Domain\Automation\Commands\DeleteAutomation\DeleteAutomationCommand;
use Domain\Automation\Commands\DeleteAutomationDraft\DeleteAutomationDraftCommand;
use Domain\Automation\Tests\Support\AutomatesChats;
use Domain\Core\Agents\Commands\AwaitProcess\AwaitProcessCommand;
use Domain\Core\Agents\Commands\CleanUpAgent\CleanUpAgentCommand;
use Domain\Core\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Domain\Core\Agents\Commands\StopAgentProcesses\StopAgentProcessesCommand;
use Domain\Core\Agents\Commands\UpdateAgent\UpdateAgentCommand;
use Domain\Core\Agents\Contracts\StartsOutsideDispatch;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Delegation\Commands\DispatchAgent\DispatchAgentCommand;
use Domain\Integrations\Commands\LimitAgent\LimitAgentCommand;
use Domain\Integrations\States\IntegrationsRootState;
use Domain\Terminals\Commands\MoveMachineAgent\MoveMachineAgentCommand;
use ReflectionProperty;
use Tests\Support\Attributes\WalkerTest;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

/**
 * An agent with a list of services starts nothing its list would not go with.
 */
#[WalkerTest]
final class StartsOutsideDispatchTest extends EngineTestCase
{
    use AutomatesChats;
    use CountsDatabaseQueries;
    use SeedsAccounts;
    use SeedsInbox;

    /**
     * The commands of these tools start nothing outside dispatch: dispatch itself, and what only changes or ends.
     */
    private const array HARMLESS = [
        DispatchAgentCommand::class,
        AwaitProcessCommand::class,
        CleanUpAgentCommand::class,
        DeleteAgentCommand::class,
        StopAgentProcessesCommand::class,
        UpdateAgentCommand::class,
        DeleteAutomationCommand::class,
        DeleteAutomationDraftCommand::class,
        MoveMachineAgentCommand::class,
    ];

    public function test_each_tool_of_agents_chats_and_automations_is_marked_or_harmless(): void
    {
        $tools = $this->app->make(ToolIndex::class);

        foreach ($tools->names() as $name) {
            if (preg_match('/^(agents|chats|automations?)_/', $name) !== 1) {
                continue;
            }

            $tool = $this->app->make($tools->classNamed($name)->get());

            if (! $tool instanceof CommandTool) {
                continue;
            }

            $command = new ReflectionProperty($tool, 'command')->getValue($tool);
            $isJudged = is_a($command, StartsOutsideDispatch::class, true) || in_array($command, self::HARMLESS, true);

            $this->assertTrue($isJudged, "Say whether {$name} starts anything outside dispatch.");
        }
    }

    public function test_an_agent_with_a_list_makes_no_automation(): void
    {
        $user = $this->actor();
        $agent = $this->agentOn($this->codexAccount('Agents'));
        $chatId = $this->openInbox('Work', [$user, $agent])->id;
        $this->dispatch(new LimitAgentCommand($agent->id, new Some([])));

        $this->assertThrows(
            fn () => $this->asActor($agent->actorId, fn () => $this->saying('Look it up.', $chatId)),
            CommandRefusedByState::class,
        );
    }

    public function test_a_signed_in_user_is_asked_no_state_of_agents(): void
    {
        $user = $this->actor();
        $frames = $this->app->make(KnownFrameReader::class);

        $this->actingAs($user);

        $queries = $this->queriesOn('actor_frames', function () use ($frames, $user): void {
            $this->assertSame([], $frames->statesLike($user, IntegrationsRootState::class));
        });

        $this->assertSame([], $queries);
    }
}
