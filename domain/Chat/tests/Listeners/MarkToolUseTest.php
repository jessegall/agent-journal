<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Engine\Drivers\ShellCall;
use App\Engine\Sessions\Events\HookCalled;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Listeners\MarkToolUse;
use Domain\Chat\Models\ChatMark;
use Illuminate\Contracts\Events\Dispatcher;
use PhpOption\None;
use PhpOption\Some;

#[Tests(MarkToolUse::class)]
final class MarkToolUseTest extends EngineTestCase
{
    private const string INBOX = 'inbox:01JAAAAAAAAAAAAAAAAAAAAAAA';

    private const string SEARCH = 'mcp__journal__search';

    public function test_a_tool_call_of_an_inbox_run_draws_a_using_mark(): void
    {
        $actorId = $this->actor()->getKey();

        $this->app->make(Dispatcher::class)->dispatch(new HookCalled('run', $actorId, 'inbox:01JAAAAAAAAAAAAAAAAAAAAAAA', 'PreToolUse', 'Bash', None::create(), new Some('npm test'), None::create(), None::create(), None::create()));

        $this->assertDatabaseHas('chat_marks', [
            'inbox_id' => '01JAAAAAAAAAAAAAAAAAAAAAAA',
            'type' => 'using',
            'subject' => 'Bash',
        ]);
    }

    public function test_a_shell_calls_mark_keeps_the_tool_call_it_shows(): void
    {
        $actorId = $this->actor()->getKey();
        $runId = $this->workInRun($this->actor(), self::INBOX)->id;
        $shell = ShellCall::requested('toolu_7', 'npm test');

        $this->app->make(Dispatcher::class)->dispatch(new HookCalled($runId, $actorId, 'inbox:01JAAAAAAAAAAAAAAAAAAAAAAA', 'PreToolUse', 'Bash', new Some($shell), new Some('npm test'), None::create(), None::create(), None::create()));

        $this->assertDatabaseHas('chat_marks', [
            'inbox_id' => '01JAAAAAAAAAAAAAAAAAAAAAAA',
            'tool_call_id' => 'toolu_7',
        ]);
    }

    public function test_a_finished_journal_search_gives_its_mark_the_number_of_results(): void
    {
        $actorId = $this->actor()->getKey();
        $events = $this->app->make(Dispatcher::class);
        $requested = new HookCalled('run', $actorId, self::INBOX, 'PreToolUse', self::SEARCH, None::create(), None::create(), new Some('toolu_9'), None::create(), None::create());
        $finished = new HookCalled('run', $actorId, self::INBOX, 'PostToolUse', self::SEARCH, None::create(), None::create(), new Some('toolu_9'), new Some('[{"key":"task:1"},{"key":"doc:2"}]'), None::create());

        $events->dispatch($requested);
        $events->dispatch($finished);

        $details = ChatMark::query()->ofToolCall('toolu_9')->firstOrFail()->details->toArray();

        $this->assertStringStartsWith('2', $details[0]['value']);
    }
}
