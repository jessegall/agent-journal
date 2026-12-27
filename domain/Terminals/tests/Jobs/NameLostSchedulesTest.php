<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Jobs;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\Some;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use Domain\Terminals\Jobs\NameLostSchedules;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(NameLostSchedules::class)]
final class NameLostSchedulesTest extends EngineTestCase
{
    use StartsTerminalChats;

    public function test_the_agent_reads_which_prompts_it_scheduled(): void
    {
        $chat = TerminalChat::query()->forRun($this->startedClaudeChat()->id)->sole();

        $this->app->call([new NameLostSchedules($chat->id, ['Look at the build.', 'Wake up and go on.']), 'handle']);

        $call = new HookCall('PreToolUse', [], ToolType::Shell, toolName: new Some('Bash'));
        $context = $this->dispatch(new ListenHookCommand($chat->agent_actor_id, $call))->context->getOrElse('');

        $this->assertStringContainsString('- Look at the build.', $context);
        $this->assertStringContainsString('- Wake up and go on.', $context);
    }
}
