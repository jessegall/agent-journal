<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Engine\Drivers\ShellCall;
use App\Engine\Sessions\Events\HookCalled;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Listeners\MarkToolUse;
use Illuminate\Contracts\Events\Dispatcher;
use PhpOption\None;
use PhpOption\Some;

#[Tests(MarkToolUse::class)]
final class MarkToolUseTest extends EngineTestCase
{
    public function test_a_tool_call_of_an_inbox_run_draws_a_using_mark(): void
    {
        $actorId = $this->actor()->getKey();

        $this->app->make(Dispatcher::class)->dispatch(new HookCalled('run', $actorId, 'inbox:01JAAAAAAAAAAAAAAAAAAAAAAA', 'PreToolUse', 'Bash', None::create(), new Some('npm test')));

        $this->assertDatabaseHas('chat_marks', ['inbox_id' => '01JAAAAAAAAAAAAAAAAAAAAAAA', 'type' => 'using', 'subject' => 'Bash']);
    }

    public function test_a_shell_calls_mark_keeps_the_tool_call_it_shows(): void
    {
        $actorId = $this->actor()->getKey();
        $shell = new ShellCall('toolu_7', 'npm test', '');

        $this->app->make(Dispatcher::class)->dispatch(new HookCalled('run', $actorId, 'inbox:01JAAAAAAAAAAAAAAAAAAAAAAA', 'PreToolUse', 'Bash', new Some($shell), new Some('npm test')));

        $this->assertDatabaseHas('chat_marks', ['inbox_id' => '01JAAAAAAAAAAAAAAAAAAAAAAA', 'tool_call_id' => 'toolu_7']);
    }
}
