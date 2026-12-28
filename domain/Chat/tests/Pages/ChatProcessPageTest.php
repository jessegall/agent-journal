<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Engine\Drivers\ShellCall;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Engine\Shell\Commands\CreateBackgroundProcess\CreateBackgroundProcessCommand;
use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Commands\StopProcess\StopProcessCommand;
use App\Engine\Shell\Contracts\ProcessLauncher;
use App\Engine\Shell\Data\CreateBackgroundProcessData;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Shell\Models\Process;
use App\Http\Data\PageActionData;
use App\Http\Enums\IconStatus;
use App\Http\Menus\RecordMenu;
use App\Http\Screens\Attributes\ChildScreen;
use Domain\Chat\Http\CommandCard;
use Domain\Chat\Http\Pages\ChatProcessPage;
use Domain\Chat\Http\Pages\ChatTerminalPage;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ChatProcessPage::class)]
final class ChatProcessPageTest extends EngineTestCase
{
    use SeedsDockItems;
    use SeedsInbox;

    public function test_a_process_that_ended_shows_all_it_printed_and_leads_back_to_the_terminal(): void
    {
        $chatId = $this->dockChat();
        $printed = implode("\n", range(1, 500));
        $process = $this->commandOf($chatId);

        $this->dispatch(new FinishProcessCommand($process->id, FinishProcessData::new(2, $printed)));

        $menu = RecordMenu::referenceTo(RecordReference::to(Process::class, $process->id));

        $this->get(CommandCard::addressOf($chatId, $process->id))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('panel.openKey', ChildScreen::of(ChatTerminalPage::class)->key)
            ->where('panel.backHref', route('chats.terminal', ['inbox' => $chatId]))
            ->where('process.reader.title', 'make')
            ->where('process.reader.meta', __('core.process.types.command'))
            ->where('process.reader.iconStatus', IconStatus::Failed->value)
            ->where('process.reader.contextMenu.mark', $menu->mark)
            ->where('process.card.output', $printed)
            ->where('process.card.value.phrase', __('chat.command_card.failed', ['code' => 2]))
            ->where('process.card.isRunning', false)
            ->where('process.card.action', null));
    }

    public function test_a_process_that_runs_shows_what_it_printed_until_now_and_can_be_stopped(): void
    {
        $chatId = $this->workingChat();
        $launcher = $this->mock(ProcessLauncher::class)->shouldIgnoreMissing();

        $launcher->shouldReceive('refusalFor', 'usedMemoryOf')->andReturn(None::create());
        $launcher->shouldReceive('outputOf')->andReturn(new Some('listening'));
        $launcher->shouldReceive('start')->andReturnTrue();

        $process = $this->dispatch(
            new CreateBackgroundProcessCommand(CreateBackgroundProcessData::new('server', 'npm start')),
        );

        $stop = PageActionData::ofCommand(__('chat.command_card.stop'), StopProcessCommand::class, $process->id);
        $label = __('chat.command_card.label');

        $meta = __('chat.command_card.numbered_label', [
            'type' => __('core.process.types.command'),
            'number' => $process->number->get(),
        ]);

        $this->get(CommandCard::addressOf($chatId, $process->id))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('process.reader.title', 'server')
            ->where('process.reader.meta', $meta)
            ->where('process.card.label', $label)
            ->where('process.card.command', 'npm start')
            ->where('process.card.output', 'listening')
            ->where('process.card.isRunning', true)
            ->where('process.card.action.href', $stop->href->get()));
    }

    public function test_a_process_that_is_no_longer_kept_or_ran_in_another_chat_says_that_its_output_is_gone(): void
    {
        $chatId = $this->workingChat();
        $viewer = $this->current()->actor();
        $secondChat = $this->openInbox('Other', [$viewer]);
        $elsewhere = $this->commandOf($secondChat->id);

        foreach ([(string) Str::ulid(), $elsewhere->id] as $processId) {
            $this->get(CommandCard::addressOf($chatId, $processId))->assertInertia(fn (AssertableInertia $page) => $page
                ->where('panel.backHref', route('chats.terminal', ['inbox' => $chatId]))
                ->where('process.card', null)
                ->where('process.reader.emptyText', __('chat.pages.process.no_longer_kept')));
        }
    }

    /**
     * A command the acting one runs in the chat.
     */
    private function commandOf(string $chatId): Process
    {
        $run = $this->workInRun($this->current()->actor(), $chatId);

        return $this->runShellCommand($run->id, ShellCall::requested('call-1', 'make'));
    }
}
