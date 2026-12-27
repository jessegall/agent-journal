<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Publishing\Commands\PublishAgentFiles\PublishAgentFilesCommand;
use App\Engine\Publishing\Jobs\InstallAgentPublication;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use Domain\Core\Agents\Tests\Support\ReadsOverview;
use Domain\Instructions\Commands\CreateUserInstruction\CreateUserInstructionCommand;
use Domain\Instructions\Data\CreateUserInstructionData;
use Domain\Terminals\Runners\TerminalAgentRunner;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Illuminate\Support\Facades\Bus;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(TerminalAgentRunner::class)]
final class InstructionsReachTerminalsTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use ReadsOverview;
    use StartsTerminalChats;

    public function test_a_version_published_to_a_terminal_agent_gives_it_only_what_changed_once(): void
    {
        Bus::fake([InstallAgentPublication::class]);

        $run = $this->startedChat();
        $agent = $this->app->make(ActorResolver::class)->actorOf($run->actorId);

        $this->app->call([new InstallAgentPublication($run->actorId, 1), 'handle']);

        $sessionCall = new HookCall(
            'SessionStart',
            ['source' => 'startup'],
            ToolType::Other,
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        $toolCall = new HookCall(
            'PreToolUse',
            [],
            ToolType::Shell,
            toolName: new Some('Bash'),
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        $this->dispatch(new ListenHookCommand($run->actorId, $sessionCall));
        $this->readOverviewAs($agent);

        $unchanged = $this->dispatch(new ListenHookCommand($run->actorId, $toolCall))->context->getOrElse('');

        $this->dispatch(
            new CreateUserInstructionCommand(
                CreateUserInstructionData::new('Deploy', 'Deploy only from the main branch.'),
            ),
        );

        $this->dispatch(new PublishAgentFilesCommand([$run->actorId]));

        $this->app->call([new InstallAgentPublication($run->actorId, 2), 'handle']);

        $notice = 'Deploy only from the main branch.';
        $response = $this->dispatch(new ListenHookCommand($run->actorId, $toolCall));
        $published = $response->context->getOrElse('');
        $again = $this->dispatch(new ListenHookCommand($run->actorId, $toolCall))->context->getOrElse('');

        $this->assertStringNotContainsString($notice, $unchanged);
        $this->assertStringContainsString($notice, $published);
        $this->assertStringNotContainsString('=== processes ===', $published);
        $this->assertTrue($response->reason->isEmpty(), 'What changed counts as read.');
        $this->assertStringNotContainsString($notice, $again);

        $this->readOverviewAs($agent);

        $versionReads = $this->queriesOn(
            'agent_publications',
            fn (): HookResponse => $this->dispatch(new ListenHookCommand($run->actorId, $toolCall)),
        );

        $this->assertCount(1, $versionReads);
    }
}
