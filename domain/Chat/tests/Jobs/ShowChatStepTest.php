<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Jobs;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Some;
use App\Engine\Sessions\Models\DriverRun;
use App\Enums\Icon;
use App\Http\Live\RecordsChanged;
use Domain\Chat\Broadcasts\ChatStepShown;
use Domain\Chat\Commands\CreateChatMark\CreateChatMarkCommand;
use Domain\Chat\Commands\UpdateChatMark\UpdateChatMarkCommand;
use Domain\Chat\Data\ChatSearchData;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Data\UpdateChatMarkData;
use Domain\Chat\Entries\ChatEntryReader;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Chat\Jobs\ShowChatStep;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\Event;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(ShowChatStep::class)]
final class ShowChatStepTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use RecordsNativeChildren;
    use SeedsInbox;
    use SeedsToolCalls;

    public function test_a_command_sends_the_line_the_page_would_read_to_the_viewer_and_makes_no_piece_of_it_stale(): void
    {
        $viewer = $this->actor();
        [$runId, $chatId] = $this->runWith($viewer);
        $page = $this->get(route('chats.show', $chatId))->viewData('page');

        Event::fake([ChatStepShown::class, RecordsChanged::class]);

        $this->play(
            $runId,
            'claude',
            'shell command',
            changes: ['tool_use_id' => 'toolu-ls', 'tool_input' => ['command' => 'ls']],
        );

        $sent = Event::dispatched(ChatStepShown::class)->last()[0];
        $shown = $this->get(route('chats.show', $chatId))->viewData('page')['props']['entries']['items'];
        $line = json_decode((string) json_encode($sent->broadcastWith()), true);

        $conversation = array_merge(...array_column($page['liveProps']['newestEntries']['listeners'], 'events'));

        $sentGroups = Event::dispatched(RecordsChanged::class)->map(
            static fn (array $change): string => '.'.$change[0]->group,
        );

        $this->assertSame([$viewer->actorId()], $sent->viewerIds);
        $this->assertSame($chatId, $line['inboxId']);
        $this->assertContainsEquals($line['entry'], $shown);
        $this->assertSame([], array_values(array_intersect($conversation, $sentGroups->all())));
    }

    public function test_a_mark_that_is_no_step_is_read_by_the_page_and_sent_to_nobody(): void
    {
        [$runId, $chatId] = $this->runWith($this->actor());

        Event::fake([ChatStepShown::class, RecordsChanged::class]);

        $mark = CreateChatMarkData::new(ChatMarkType::Working, 'Ready');

        $this->dispatch(new CreateChatMarkCommand($chatId, $mark, new Some($runId)));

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

        $step = CreateChatMarkData::requestOf('Search', Icon::Activity);
        $agentId = DriverRun::query()->findOrFail($runId)->actor_id;
        $create = new CreateChatMarkCommand($chatId, $step, new Some($runId));
        $mark = $this->asActor($agentId, fn (): mixed => $this->dispatch($create));

        $hit = ['title' => str_repeat('x', ChatStepShown::ENTRY_BYTES_LIMIT), 'href' => null];
        $search = ChatSearchData::from(['words' => 'plan', 'place' => 'Talk', 'count' => 1, 'hits' => [$hit]]);

        $update = new UpdateChatMarkCommand($mark->id, UpdateChatMarkData::new('Result', 'Found 1', $search));

        $this->asActor($agentId, fn (): mixed => $this->dispatch($update));

        $sent = Event::dispatched(ChatStepShown::class)->last()[0];

        $this->assertSame(['inboxId' => $chatId, 'entryId' => $sent->entry->id], $sent->broadcastWith());
    }

    public function test_every_user_who_views_gets_the_hits_of_every_chat(): void
    {
        $other = $this->actor();
        $secretId = $this->openInbox('Secret', [$other])->id;
        $viewer = $this->actor();
        $agent = $this->hostOn('claude');
        $chatId = $this->openInbox('Talk', [$viewer, $other, $agent])->id;
        $runId = $this->startChatRun($agent, $chatId);

        Event::fake([ChatStepShown::class]);

        $step = CreateChatMarkData::requestOf('mcp__journal__search', Icon::Activity);
        $create = new CreateChatMarkCommand($chatId, $step, new Some($runId));
        $mark = $this->asActor($agent, fn (): mixed => $this->dispatch($create));

        $hit = [
            'title' => 'Secret',
            'href' => null,
            'record' => InboxSubject::of($secretId),
        ];

        $search = ChatSearchData::from([
            'words' => 'plan',
            'place' => 'in chats',
            'count' => 1,
            'hits' => [$hit],
        ]);

        $update = new UpdateChatMarkCommand($mark->id, UpdateChatMarkData::new('Result', 'Found 1', $search));

        $this->asActor($agent, fn (): mixed => $this->dispatch($update));

        $filters = InboxFilters::all()->only($chatId)->withMembers();
        $inbox = $this->domain(InboxesApi::class)->findMany($filters)->sole();
        $reader = $this->app->make(ChatEntryReader::class);

        $singleViewerQueries = $this->queriesOn(
            'agents',
            fn () => $reader->stepsFor($inbox, $mark->id, [$viewer->actorId()]),
        );

        $manyViewerQueries = $this->queriesOn(
            'agents',
            fn () => $reader->stepsFor($inbox, $mark->id, [$viewer->actorId(), $other->actorId()]),
        );

        $titles = [];

        foreach (Event::dispatched(ChatStepShown::class)->slice(-2) as [$sent]) {
            $line = json_encode($sent->broadcastWith());

            $titles[$sent->viewerIds[0]] = str_contains((string) $line, 'Secret');
        }

        $this->assertEquals([$viewer->actorId() => true, $other->actorId() => true], $titles);
        $this->assertLessThan(2 * count($singleViewerQueries), count($manyViewerQueries));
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
        $chatId = $this->openInbox('Talk', [$viewer, $agent])->id;

        return [$this->startChatRun($agent, $chatId), $chatId];
    }
}
