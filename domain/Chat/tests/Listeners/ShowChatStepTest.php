<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Some;
use App\Http\Live\RecordsChanged;
use Domain\Chat\Broadcasts\ChatStepShown;
use Domain\Chat\Commands\CreateChatMark\CreateChatMarkCommand;
use Domain\Chat\Commands\UpdateChatMark\UpdateChatMarkCommand;
use Domain\Chat\Data\ChatSearchData;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Data\UpdateChatMarkData;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Chat\Listeners\ShowChatStep;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Illuminate\Support\Facades\Event;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(ShowChatStep::class)]
final class ShowChatStepTest extends EngineTestCase
{
    use RecordsNativeChildren;
    use SeedsToolCalls;

    public function test_a_command_sends_the_line_the_page_would_read_to_the_viewer_and_makes_no_piece_of_it_stale(): void
    {
        $viewer = $this->actor();
        [$runId, $chatId] = $this->runWith($viewer);
        $page = $this->get(route('chats.show', $chatId))->viewData('page');

        Event::fake([ChatStepShown::class, RecordsChanged::class]);

        $this->play($runId, 'claude', 'shell command', changes: ['tool_use_id' => 'toolu-ls', 'tool_input' => ['command' => 'ls']]);

        $sent = Event::dispatched(ChatStepShown::class)->last()[0];
        $shown = $this->get(route('chats.show', $chatId))->viewData('page')['props']['entries']['items'];
        $line = json_decode((string) json_encode($sent->broadcastWith()), true);

        $conversation = array_merge(...array_column($page['liveProps']['newestEntries']['listeners'], 'events'));
        $told = Event::dispatched(RecordsChanged::class)->map(static fn (array $change): string => '.'.$change[0]->group);

        $this->assertSame([$viewer->actorId()], $sent->viewerIds);
        $this->assertSame($chatId, $line['inboxId']);
        $this->assertContainsEquals($line['entry'], $shown);
        $this->assertSame([], array_values(array_intersect($conversation, $told->all())));
    }

    public function test_a_mark_that_is_no_step_is_read_by_the_page_and_sent_to_nobody(): void
    {
        [$runId, $chatId] = $this->runWith($this->actor());

        Event::fake([ChatStepShown::class, RecordsChanged::class]);

        $this->dispatch(new CreateChatMarkCommand($chatId, CreateChatMarkData::new(ChatMarkType::Done, 'Ready'), new Some($runId)));

        Event::assertNotDispatched(ChatStepShown::class);
        Event::assertDispatched(
            RecordsChanged::class,
            static fn (RecordsChanged $change): bool => $change->group === "ChatEvent@inbox:$chatId",
        );
    }

    public function test_a_line_too_big_for_a_broadcast_is_left_out_so_the_page_reads_it(): void
    {
        [$runId, $chatId] = $this->runWith($this->actor());

        Event::fake([ChatStepShown::class]);

        $step = CreateChatMarkData::new(ChatMarkType::Using, 'Search');
        $mark = $this->dispatch(new CreateChatMarkCommand($chatId, $step, new Some($runId)));

        $hit = ['title' => str_repeat('x', ChatStepShown::ENTRY_BYTES_LIMIT), 'href' => null];
        $search = ChatSearchData::from(['words' => 'plan', 'place' => 'Talk', 'count' => 1, 'hits' => [$hit]]);

        $this->dispatch(new UpdateChatMarkCommand($mark->id, UpdateChatMarkData::new('Result', 'Found 1', $search)));

        $sent = Event::dispatched(ChatStepShown::class)->last()[0];

        $this->assertSame(['inboxId' => $chatId], $sent->broadcastWith());
    }

    /**
     * A run of an agent in a chat with the viewer and that chat, by their ids.
     *
     * @param  Actor  $viewer
     * @return array{string, string}
     */
    private function runWith(Actor $viewer): array
    {
        $agent = $this->hostOn('claude');
        $chatId = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$viewer, $agent])->id;

        return [$this->startChatRun($agent, $chatId), $chatId];
    }
}
