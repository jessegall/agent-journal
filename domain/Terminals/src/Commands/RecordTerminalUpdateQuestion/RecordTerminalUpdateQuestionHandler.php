<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\RecordTerminalUpdateQuestion;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Terminals\Events\TerminalUpdateChanged;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\TerminalUpdateLog;
use Generator;

#[Handles(RecordTerminalUpdateQuestionCommand::class)]
final readonly class RecordTerminalUpdateQuestionHandler extends CommandHandler
{
    public function __construct(private TerminalUpdateLog $terminals) {}

    /**
     * Keeps where the question stands for the chat, which shows it again.
     *
     * @param  RecordTerminalUpdateQuestionCommand  $command
     * @param  TerminalChat  $terminalChat
     * @return Generator<int, TerminalUpdateChanged, mixed, TerminalChat>
     */
    public function handle(RecordTerminalUpdateQuestionCommand $command, TerminalChat $terminalChat): Generator
    {
        foreach ($this->terminals->stateOf($terminalChat->driver_run_id) as $state) {
            $this->terminals->note($terminalChat->driver_run_id, $state->withQuestion($command->question));

            yield TerminalUpdateChanged::of($terminalChat->asResource());
        }

        return $terminalChat;
    }
}
