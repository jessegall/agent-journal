<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Engine\Sessions\Events\HookCalled;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Listeners\MarkToolUse;
use Illuminate\Contracts\Events\Dispatcher;
use PhpOption\None;

#[Tests(MarkToolUse::class)]
final class MarkToolUseTest extends EngineTestCase
{
    public function test_a_tool_call_of_an_inbox_run_draws_a_using_mark(): void
    {
        $agent = $this->actor()->getKey();

        $this->app->make(Dispatcher::class)->dispatch(new HookCalled('run', $agent, 'inbox:01JAAAAAAAAAAAAAAAAAAAAAAA', 'PreToolUse', 'Bash', None::create()));

        $this->assertDatabaseHas('chat_marks', ['inbox_id' => '01JAAAAAAAAAAAAAAAAAAAAAAA', 'type' => 'using', 'subject' => 'Bash']);
    }
}
