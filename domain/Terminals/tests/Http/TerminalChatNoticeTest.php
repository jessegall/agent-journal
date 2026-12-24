<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Http;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Terminals\Http\Extensions\TerminalChatNotice;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(TerminalChatNotice::class)]
final class TerminalChatNoticeTest extends EngineTestCase
{
    use StartsTerminalChats;

    public function test_a_second_chat_of_the_agent_speaks_of_the_terminal_it_works_in(): void
    {
        $run = $this->startedChat();
        $terminal = TerminalChat::query()->forRun($run->id)->sole();
        $agent = $this->app->make(ActorResolver::class)->actorOf($terminal->agent_actor_id);
        $secondId = $this->domain(InboxesApi::class)->create(label: 'Lamps', members: [$agent])->id;
        $notices = $this->app->make(TerminalChatNotice::class);

        $this->assertTrue($notices->noticeOf($secondId, $terminal->agent_actor_id)->isEmpty());

        $this->dispatch(new EndDriverRunCommand($run->id));

        $notice = $notices->noticeOf($secondId, $terminal->agent_actor_id)->getOrThrow();

        $this->assertSame(__('terminals.chat_notice.offline'), $notice->text);
        $this->assertStringContainsString($terminal->inbox_id, $notice->command);
    }
}
