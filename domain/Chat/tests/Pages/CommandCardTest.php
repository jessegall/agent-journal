<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Engine\Drivers\ShellCall;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Commands\RecordProcessWait\RecordProcessWaitCommand;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Shell\Dto\ExpectedMemory;
use App\Engine\Shell\Dto\ProcessMemory;
use App\Engine\Shell\Dto\ProcessObservation;
use App\Engine\Shell\Dto\QueueSlotHolder;
use App\Engine\Shell\Enums\ProcessSource;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Enums\ProcessType;
use App\Engine\Shell\Enums\StopReason;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\Resources\ProcessResource;
use App\Http\Data\ProcessMemoryData;
use App\Http\Data\ProcessStateData;
use App\Http\Enums\IconStatus;
use App\Http\Enums\StateTone;
use Carbon\CarbonImmutable;
use Domain\Chat\Data\CommandCardData;
use Domain\Chat\Enums\ProcessOutcome;
use Domain\Chat\Enums\RecordCardStatus;
use Domain\Chat\Http\CommandCard;
use Domain\Chat\Support\RecordCardRegistry;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CommandCard::class)]
final class CommandCardTest extends EngineTestCase
{
    use SeedsDockItems;

    public function test_a_command_shows_the_end_of_its_output_and_opens_beside_its_chat(): void
    {
        $chatId = $this->workingChat();
        $run = $this->workInRun($this->current()->actor(), $chatId);
        $process = $this->runShellCommand($run->id, ShellCall::requested('call-1', 'make'));

        $this->dispatch(new FinishProcessCommand($process->id, FinishProcessData::new(0, "<b>ok</b>\n")));

        $reference = RecordReference::to(Process::class, $process->id);
        $card = $this->domain(RecordCardRegistry::class)->cardsOf([$reference])[$reference->toText()];

        $this->assertInstanceOf(CommandCardData::class, $card);
        $this->assertSame('make', $card->title);
        $this->assertSame('<b>ok</b>', $card->output->get());
        $this->assertSame(RecordCardStatus::Ended, $card->status);
        $this->assertSame(CommandCard::addressOf($chatId, $process->id), $card->href);

        $this->assertSame([IconStatus::Done, ProcessOutcome::Success->label()], [
            $card->iconStatus->get(),
            $card->badge->label,
        ]);

        $this->assertTrue($card->value?->runningSince->isEmpty());
    }

    public function test_a_command_shows_only_the_last_hundred_lines_of_a_long_output(): void
    {
        $chatId = $this->workingChat();
        $run = $this->workInRun($this->current()->actor(), $chatId);
        $process = $this->runShellCommand($run->id, ShellCall::requested('call-1', 'make'));

        $this->dispatch(
            new FinishProcessCommand($process->id, FinishProcessData::new(0, implode("\n", range(1, 150)))),
        );

        $lines = explode("\n", $this->cardOfProcess($process->id)->output->get());

        $this->assertSame(['51', '150'], [$lines[0], end($lines)]);
        $this->assertCount(100, $lines);
    }

    public function test_a_failed_command_says_failed_and_a_running_one_counts_its_time(): void
    {
        $chatId = $this->workingChat();
        $run = $this->workInRun($this->current()->actor(), $chatId);
        $failed = $this->runShellCommand($run->id, ShellCall::requested('call-1', 'make'));
        $running = $this->runShellCommand($run->id, ShellCall::requested('call-2', 'sleep 9'));

        $this->dispatch(new FinishProcessCommand($failed->id, FinishProcessData::new(2)));

        $failedCard = $this->cardOfProcess($failed->id);
        $runningCard = $this->cardOfProcess($running->id);

        $this->assertSame([IconStatus::Failed, ProcessOutcome::Failed->label()], [
            $failedCard->iconStatus->get(),
            $failedCard->badge->label,
        ]);

        $this->assertSame(StateTone::Danger, $failedCard->value?->tone);
        $this->assertSame(__('chat.command_card.failed', ['code' => 2]), $failedCard->value->phrase->get());
        $this->assertSame(IconStatus::Working, $runningCard->iconStatus->get());
        $this->assertTrue($runningCard->value?->runningSince->isDefined());
        $this->assertSame(StateTone::Busy, $runningCard->value->tone);
    }

    public function test_a_command_that_waits_elsewhere_says_waiting_without_a_clock(): void
    {
        $chatId = $this->workingChat();
        $run = $this->workInRun($this->current()->actor(), $chatId);
        $process = $this->runShellCommand($run->id, ShellCall::requested('call-1', 'make'));

        $this->dispatch(new RecordProcessWaitCommand($process->id, true));

        $card = $this->cardOfProcess($process->id);

        $this->assertSame([IconStatus::Resting, ProcessOutcome::Waiting->label()], [
            $card->iconStatus->get(),
            $card->badge->label,
        ]);

        $this->assertSame(StateTone::Waiting, $card->value?->tone);
        $this->assertSame(__('chat.command_card.waiting'), $card->value->text->get());
        $this->assertTrue($card->value->runningSince->isEmpty());
    }

    #[TestWith([StopReason::Driver, 'core.engine.shell.stop_reason.driver'])]
    #[TestWith([StopReason::Requested, 'core.engine.shell.stop_reason.requested'])]
    #[TestWith([StopReason::AgentStopped, 'core.engine.shell.stop_reason.agent_stopped'])]
    public function test_a_stopped_command_has_the_words_of_the_panel_processes(StopReason $reason, string $key): void
    {
        $seen = $this->process(ProcessStatus::Stopped, new Some('server'), stopReason: new Some($reason));
        $stopped = new ProcessObservation($seen->process, $seen->requestId, 0, stopperName: new Some('Ada'));
        $now = CarbonImmutable::now();

        $card = CommandCardData::ofObservation($stopped, '/chats', $now);
        $panel = ProcessStateData::ofObservation($stopped, $now);

        $this->assertSame(__($key, ['name' => 'Ada']), $card->badge->label);
        $this->assertSame($panel->words, $card->badge->label);
    }

    public function test_a_card_has_no_button_and_one_waited_for_says_when_its_output_shows(): void
    {
        $now = CarbonImmutable::now();

        $background = CommandCardData::ofObservation(
            $this->process(ProcessStatus::Running, new Some('server')),
            '/chats',
            $now,
        );

        $waited = CommandCardData::ofObservation(
            $this->process(ProcessStatus::Running, None::create()),
            '/chats',
            $now,
        );

        $stopped = CommandCardData::ofObservation(
            $this->process(ProcessStatus::Stopped, new Some('server')),
            '/chats',
            $now,
        );

        $this->assertSame('server', $background->title);
        $this->assertTrue($background->action->isEmpty());
        $this->assertSame(__('chat.command_card.output_when_ended'), $waited->emptyText);
        $this->assertSame(RecordCardStatus::Ended, $stopped->status);
        $this->assertSame(IconStatus::Cancelled, $stopped->iconStatus->get());
    }

    public function test_a_queued_command_stays_open_and_only_its_panel_has_stop(): void
    {
        $queued = $this->process(ProcessStatus::Queued, new Some('tests'));
        $card = CommandCardData::ofObservation($queued, '/chats', CarbonImmutable::now());

        $this->assertSame(RecordCardStatus::Open, $card->status);
        $this->assertSame('Queued · 2nd', $card->value?->text->get());
        $this->assertTrue($card->value?->runningSince->isEmpty());
        $this->assertTrue($card->action->isEmpty());
        $this->assertTrue($card->withStop($queued->process)->action->isDefined());
    }

    public function test_the_memory_of_a_command_stands_behind_its_value_and_nothing_when_nobody_knows(): void
    {
        $now = CarbonImmutable::now();
        $needed = ProcessMemory::needed(new ExpectedMemory(1800 * 1024 ** 2, runCount: 5), isGivenByAgent: false);
        $queued = $this->process(ProcessStatus::Queued, new Some('tests'));
        $known = $this->process(ProcessStatus::Queued, new Some('tests'), memory: new Some($needed));

        $card = CommandCardData::ofObservation($known, '/chats', $now);
        $unknown = CommandCardData::ofObservation($queued, '/chats', $now);

        $this->assertEquals(ProcessMemoryData::ofMemory($needed), $card->value?->memory->get());
        $this->assertTrue($unknown->value?->memory->isEmpty());
    }

    public function test_a_queued_command_says_whose_commands_run_and_for_how_long(): void
    {
        $queued = $this->process(ProcessStatus::Queued, new Some('tests'));
        $slotHolders = [new QueueSlotHolder('Ada', 'suite', 12, 9), new QueueSlotHolder('Grace', 'build', 14, 3)];

        $observation = new ProcessObservation($queued->process, $queued->requestId, 2, $slotHolders);
        $card = CommandCardData::ofObservation($observation, '/chats', CarbonImmutable::now());

        $processes = "{$slotHolders[0]->shortLabel()}, {$slotHolders[1]->shortLabel()}";

        $this->assertSame(__('chat.command_card.running_now', ['processes' => $processes]), $card->emptyText);
    }

    public function test_a_queued_command_says_that_it_waits_for_memory_only_once_its_card_is_opened(): void
    {
        $queued = $this->process(ProcessStatus::Queued, new Some('tests'));
        $reason = __('core.engine.shell.memory_wait.computer');
        $holder = new QueueSlotHolder('Ada', 'suite', 12, 9);

        $observationWith = static fn (array $holders): ProcessObservation => new ProcessObservation(
            $queued->process,
            $queued->requestId,
            2,
            $holders,
            waitReason: new Some($reason),
        );

        $card = CommandCardData::ofObservation($observationWith([]), '/chats', CarbonImmutable::now());
        $cardBehind = CommandCardData::ofObservation($observationWith([$holder]), '/chats', CarbonImmutable::now());

        $this->assertSame('Queued · 2nd', $card->value?->text->get());
        $this->assertSame($reason, $card->emptyText);
        $this->assertStringStartsWith("{$reason}\n", $cardBehind->emptyText);
        $this->assertStringContainsString($holder->shortLabel(), $cardBehind->emptyText);
    }

    public function test_a_card_names_what_a_process_is_by_the_same_word_before_while_and_after_it_runs(): void
    {
        foreach (ProcessType::cases() as $type) {
            foreach ([ProcessStatus::Queued, ProcessStatus::Running, ProcessStatus::Finished] as $status) {
                $observation = $this->process($status, new Some('suite'), $type);
                $card = CommandCardData::ofObservation($observation, '/chats', CarbonImmutable::now());

                $this->assertSame($type->label(), $card->label);
            }
        }
    }

    public function test_a_card_shows_the_icon_of_its_type(): void
    {
        foreach (ProcessType::cases() as $type) {
            $observation = $this->process(ProcessStatus::Running, new Some('suite'), $type);
            $card = CommandCardData::ofObservation($observation, '/chats', CarbonImmutable::now());

            $this->assertSame($type->icon(), $card->icon);
        }
    }

    /**
     * A process in the given state, as a reader observes it, started a minute ago.
     *
     * @param  ProcessStatus  $status
     * @param  Option<string>  $name
     * @param  ProcessType  $type
     * @param  Option<ProcessMemory>  $memory
     * @param  Option<StopReason>  $stopReason
     * @return ProcessObservation
     */
    private function process(
        ProcessStatus $status,
        Option $name,
        ProcessType $type = ProcessType::Command,
        Option $memory = new None(),
        Option $stopReason = new None(),
    ): ProcessObservation {
        $process = ProcessResource::from([
            'id' => (string) Str::ulid(),
            'actor_id' => (string) Str::ulid(),
            'run_id' => (string) Str::ulid(),
            'tool_call_id' => 'call-1',
            'command' => 'npm run serve',
            'output' => null,
            'status' => $status,
            'name' => $name,
            'exit_code' => null,
            'working_folder' => null,
            'created_at' => now()->subMinutes(5),
            'type' => $type,
            'source' => $name->isDefined() ? ProcessSource::Tool : ProcessSource::Shell,
            'started_at' => $status->is(ProcessStatus::Queued) ? null : now()->subMinute()->toDateTimeString(),
            'updated_at' => now(),
            'number' => new None(),
            'stop_requested_at' => new None(),
            'idle_minutes' => new None(),
            'stop_reason' => $stopReason,
            'stopper_actor_id' => new None(),
        ]);

        return new ProcessObservation($process, 'call-1', 2, memory: $memory);
    }

    /**
     * The card of the process as the record card reader gives it.
     */
    private function cardOfProcess(string $processId): CommandCardData
    {
        $reference = RecordReference::to(Process::class, $processId);
        $card = $this->domain(RecordCardRegistry::class)->cardsOf([$reference])[$reference->toText()];

        $this->assertInstanceOf(CommandCardData::class, $card);

        return $card;
    }
}
