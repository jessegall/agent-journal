<?php

declare(strict_types=1);

namespace Tests\Chat;

use App\Engine\Presence\Commands\RecordActorPresence\RecordActorPresenceCommand;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use Domain\Chat\Dto\ChatNotice;
use Domain\Chat\Support\ChatNoticeReader;
use Domain\Core\Agents\Commands\StartWithNotice\StartWithNoticeCommand;
use Domain\Core\Agents\Data\HoldAgentNoticeData;
use Domain\Core\Agents\Jobs\LookForUntakenNews;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ChatNoticeReader::class)]
final class ChatNoticeReaderOfDomainsTest extends EngineTestCase
{
    use StartsTerminalChats;

    public function test_the_way_back_to_a_closed_terminal_shows_before_the_news_it_does_not_take(): void
    {
        $terminal = $this->terminalWithUntakenNews();
        $told = $this->noticeOf($terminal);

        $this->assertStringStartsWith(Str::before(__('chat.untaken_news.notice'), ' :since'), $told->text);

        $this->dispatch(new EndDriverRunCommand($terminal->driver_run_id));

        $way = $this->noticeOf($terminal);

        $this->assertSame(__('terminals.chat_notice.offline'), $way->text);
        $this->assertStringContainsString($terminal->inbox_id, $way->command->get());
    }

    /**
     * A terminal that is open and whose agent took none of its news for eleven minutes.
     */
    private function terminalWithUntakenNews(): TerminalChat
    {
        $this->freezeSecond();

        Queue::fake([LookForUntakenNews::class, StartWithNotice::class]);

        $run = $this->startedChat();
        $terminal = TerminalChat::query()->forRun($run->id)->sole();
        $data = HoldAgentNoticeData::new('notice:1', 'Something waits for you.');

        $this->dispatch(new StartWithNoticeCommand($terminal->agent_actor_id, $data));
        $this->travel(11)->minutes();
        $this->dispatch(new RecordActorPresenceCommand($terminal->agent_actor_id));

        $this->app->call([Queue::pushed(LookForUntakenNews::class)->last(), 'handle']);

        return $terminal;
    }

    /**
     * What the chat of the terminal says, as a new request reads it.
     */
    private function noticeOf(TerminalChat $terminal): ChatNotice
    {
        $this->app->forgetScopedInstances();
        $this->actingOwner();

        return $this->app->make(ChatNoticeReader::class)
            ->noticeOf($terminal->inbox_id, $terminal->agent_actor_id)
            ->get();
    }
}
