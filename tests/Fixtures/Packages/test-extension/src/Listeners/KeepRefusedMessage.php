<?php

declare(strict_types=1);

namespace Domain\TestExtension\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\Core\Inboxes\Events\AgentMessageRefused;
use Domain\TestExtension\Commands\CreateTestNote\CreateTestNoteCommand;
use Domain\TestExtension\Data\CreateNoteData;
use Illuminate\Support\Str;

/**
 * Creates a note of each message an agent was refused, as its own list of refusals.
 */
final readonly class KeepRefusedMessage
{
    private const int SHOWN_CHARACTERS = 150;

    public function __construct(private CommandBus $commands) {}

    /**
     * Creates the note of the refusal.
     */
    public function handle(AgentMessageRefused $refused): void
    {
        $line = Str::limit(__('test_extension.note_of_refusal', ['reason' => $refused->reason]), self::SHOWN_CHARACTERS);

        $this->commands->dispatch(new CreateTestNoteCommand(CreateNoteData::new($line)));
    }
}
