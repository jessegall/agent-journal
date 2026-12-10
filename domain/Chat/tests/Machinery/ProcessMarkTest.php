<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Machinery;

use App\Deprecated\Bus\Contracts\CommandBus;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use App\Deprecated\Processes\Commands\RecordRunEvents\RecordRunEventsCommand;
use App\Deprecated\Processes\Commands\StartProcess\StartProcessCommand;
use App\Deprecated\Processes\Dtos\RunEventBatch;
use App\Deprecated\Processes\Enums\RunEventType;
use App\Deprecated\Processes\Enums\Tone;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Projects\Dtos\ProjectSelection;
use App\Deprecated\Shell\Enums\ShellCommandGroup;
use App\Deprecated\States\Contracts\StateBuilder;
use App\Deprecated\States\StartPayloads\InboxReading;
use Domain\Chat\Commands\StartChat\StartChatCommand;
use Domain\Chat\Enums\ChatMessageType;
use Domain\Chat\Enums\RunPresentation;
use Domain\Chat\Listeners\Marks\ProcessMark;
use Domain\Chat\Models\ActivityMark;
use Domain\Chat\Models\ChatMessage;
use Domain\Chat\Models\DockEntry;
use Domain\Chat\Models\ProcessCard;
use Domain\Chat\Tests\TestCase;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;

/**
 * A run shown in the conversation it started from: once it outlasts a quick command its card docks in that chat with
 * one row, the agent's other chats stay quiet, and its end replaces what the card says on the same row.
 */
#[TestsMachinery(ProcessMark::class)]
final class ProcessMarkTest extends TestCase
{
    use CommitsHookRecords;

    protected const array TABLES = [
        'agent_stacks',
        'chat_activity_marks',
        'chat_messages',
        'dock_entries',
        'inbox_members',
        'message_handlings',
        'message_reads',
        'messages',
        'pending_fact_deliveries',
        'process_cards',
        'process_runs',
        'shell_receipts',
    ];

    public function test_a_run_that_outlasts_a_quick_command_docks_once_in_its_chat_and_its_end_updates_that_record(): void
    {
        $this->journal->owner()->agent('Builder')->agent('Planner');
        $owner = $this->journal->actorCalled('Owner');
        $builder = $this->journal->actorCalled('Builder');
        $chat = $this->journal->actAs('Owner')->run(new StartChatCommand([$owner, $builder]))->get()->id;
        $other = $this->journal->actAs('Owner')->run(new StartChatCommand([$owner, $builder, $this->journal->actorCalled('Planner')]))->get()->id;
        $this->journal->actAs('Owner')->run(new SendMessageCommand($chat, 'Build the viewer.'));
        $reading = $this->app->make(StateBuilder::class)->make(new InboxReading($chat, $builder->actorId()));
        $this->journal->pushState('Builder', $reading);

        $run = $this->journal->actAs('Builder')->processRun('Build', 'sleep 60')->outlastedRun('Build')
            ->processRunCalled('Build');
        $record = ChatMessage::query()->where('inbox_id', $chat)->where('source_id', $run->id)->sole();
        $running = ActivityMark::query()->sole();

        $this->finishRun($run);

        $finished = ActivityMark::query()->sole();
        $this->assertSame(1, DockEntry::query()->where('chat_id', $chat)->where('dockable_id', $run->id)->count());
        $this->assertSame(0, DockEntry::query()->where('chat_id', $other)->count());
        $this->assertSame(ChatMessageType::Event, $record->type);
        $this->assertSame(1, ChatMessage::query()->where('source_id', $run->id)->count());
        $this->assertSame(1, $running->version);
        $this->assertSame(2, $finished->version);
        $this->assertSame(RunPresentation::Finished, ProcessCard::query()->findOrFail($run->id)->presentation);
        $this->assertSame([Tone::Neutral, Tone::Neutral], [$running->shown->tone, $finished->shown->tone]);
    }

    public function test_a_started_process_shows_starting_until_its_first_segment_spawns_then_running(): void
    {
        config(['journal.processes.runner' => true]);
        $this->journal->owner()->agent('Builder')->holdSupervisorStarts();
        $owner = $this->journal->actorCalled('Owner');
        $builder = $this->journal->actorCalled('Builder');
        $chat = $this->journal->actAs('Owner')->run(new StartChatCommand([$owner, $builder]))->get()->id;
        $this->journal->actAs('Owner')->run(new SendMessageCommand($chat, 'Start the server.'));
        $reading = $this->app->make(StateBuilder::class)->make(new InboxReading($chat, $builder->actorId()));
        $this->journal->pushState('Builder', $reading);
        $this->journal->sessionOf('Builder')->runIn('container-1');

        $start = new StartProcessCommand(line: 'sleep 60', name: 'start the server', group: ShellCommandGroup::Tool, projectSelectionKey: ProjectSelection::all()->key());
        $number = $this->journal->runAs('Builder', $start)->get()->output;
        $run = $this->journal->assertSupervisorStarted($number)->runOfOutput($number);
        $starting = ActivityMark::query()->sole()->shown;
        $this->spawnRun($run);
        $running = ActivityMark::query()->sole()->shown;

        $this->assertSame(['Starting', 'Running'], [$starting->status, $running->status]);
        $this->assertSame(RunPresentation::Running, ProcessCard::query()->findOrFail($run->id)->presentation);
    }

    private function spawnRun(ProcessRun $run): void
    {
        $piece = ['node' => 1, 'attempt' => 1, 'operation' => 'sleep'];
        $queue = ['sequence' => 1, 'type' => RunEventType::SegmentQueued->value, 'segment' => $piece];
        $start = ['sequence' => 2, 'type' => RunEventType::SegmentStartedInside->value, 'segment' => $piece, 'host' => 'container-1'];
        $events = RunEventBatch::from(['events' => [$queue, $start]]);

        $this->app->make(CommandBus::class)->run(new RecordRunEventsCommand($run->id, $events));
    }

    private function finishRun(ProcessRun $run): void
    {
        $finish = ['sequence' => 2, 'type' => RunEventType::RunFinished->value, 'code' => 0];
        $events = RunEventBatch::from(['events' => [$finish]]);

        $this->app->make(CommandBus::class)->run(new RecordRunEventsCommand($run->id, $events));
    }
}
