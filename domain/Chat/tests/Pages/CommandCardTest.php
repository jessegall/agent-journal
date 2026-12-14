<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Engine\Drivers\ShellCall;
use App\Engine\Records\RecordReference;
use App\Engine\Shell\Commands\CreateProcess\CreateProcessCommand;
use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\Resources\ProcessResource;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Http\Enums\RecordCardStatus;
use App\Http\RecordCards\RecordCardReader;
use Domain\Chat\Data\CommandCardData;
use Domain\Chat\Http\CommandCard;
use Domain\Chat\Http\Pages\ChatTerminalPage;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Illuminate\Support\Str;
use PhpOption\None;
use PhpOption\Some;

#[Tests(CommandCard::class)]
final class CommandCardTest extends EngineTestCase
{
    use SeedsDockItems;

    public function test_a_command_shows_the_end_of_its_output_and_opens_the_terminal_of_its_chat(): void
    {
        $chatId = $this->workingChat();
        $run = $this->workInRun($this->current()->actor(), 'inbox:'.$chatId);
        $process = $this->dispatch(new CreateProcessCommand($this->current()->actor()->getKey(), $run->id, ShellCall::requested('call-1', 'make')));

        $this->dispatch(new FinishProcessCommand($process->id, FinishProcessData::from([
            'output' => "<b>ok</b>\n",
            'exitCode' => 0,
        ])));

        $reference = RecordReference::to(Process::class, $process->id);
        $card = $this->domain(RecordCardReader::class)->cardsOf([$reference])[$reference->toText()];

        $this->assertInstanceOf(CommandCardData::class, $card);
        $this->assertSame('make', $card->title);
        $this->assertSame("<b>ok</b>\n", $card->output);
        $this->assertSame(RecordCardStatus::Ended, $card->status);
        $this->assertSame(route(ChatTerminalPage::route(), ['inbox' => $chatId]), $card->href);
    }

    public function test_a_background_command_that_runs_offers_stop_and_one_waited_for_says_when_its_output_shows(): void
    {
        $background = CommandCardData::ofProcess($this->process(ProcessStatus::Running, new Some('server')), '/chats');
        $waited = CommandCardData::ofProcess($this->process(ProcessStatus::Running, None::create()), '/chats');
        $stopped = CommandCardData::ofProcess($this->process(ProcessStatus::Stopped, new Some('server')), '/chats');

        $this->assertSame('server', $background->title);
        $this->assertTrue($background->stop->isDefined());
        $this->assertTrue($waited->stop->isEmpty());
        $this->assertSame(__('chat.command_card.output_when_ended'), $waited->emptyText);
        $this->assertTrue($stopped->stop->isEmpty());
        $this->assertSame(RecordCardStatus::Ended, $stopped->status);
    }

    /**
     * A process in the given state, as a resource.
     *
     * @param  ProcessStatus  $status
     * @param  Some<string>|None  $name
     * @return ProcessResource
     */
    private function process(ProcessStatus $status, Some|None $name): ProcessResource
    {
        return ProcessResource::from([
            'id' => (string) Str::ulid(),
            'actor_id' => (string) Str::ulid(),
            'run_id' => (string) Str::ulid(),
            'command' => 'npm run serve',
            'output' => None::create(),
            'status' => $status,
            'name' => $name,
            'exit_code' => None::create(),
            'working_folder' => None::create(),
        ]);
    }
}
