<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Engine\Sessions\Events\DriverRunEnded;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\ChatStore;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Chat\Listeners\MarkStoppedRun;
use Illuminate\Contracts\Events\Dispatcher;

#[Tests(MarkStoppedRun::class)]
final class MarkStoppedRunTest extends EngineTestCase
{
    private const string CHAT = '01JAAAAAAAAAAAAAAAAAAAAAAA';

    public function test_a_run_that_ends_while_its_agent_still_works_draws_a_stopped_mark(): void
    {
        $agent = $this->actor()->getKey();
        $this->domain(ChatStore::class)->createMark($agent, new CreateChatMarkData(self::CHAT, ChatMarkType::Using, 'Bash'));

        $this->app->make(Dispatcher::class)->dispatch(new DriverRunEnded('run', $agent, 'inbox:'.self::CHAT));

        $this->assertDatabaseHas('chat_marks', ['inbox_id' => self::CHAT, 'type' => 'stopped']);
    }

    public function test_a_run_that_ended_its_turn_draws_nothing_more(): void
    {
        $agent = $this->actor()->getKey();
        $this->domain(ChatStore::class)->createMark($agent, new CreateChatMarkData(self::CHAT, ChatMarkType::Done));

        $this->app->make(Dispatcher::class)->dispatch(new DriverRunEnded('run', $agent, 'inbox:'.self::CHAT));

        $this->assertDatabaseMissing('chat_marks', ['inbox_id' => self::CHAT, 'type' => 'stopped']);
    }
}
