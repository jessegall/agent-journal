<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\AskAboutTerminalUpdates;

use App\Drivers\DriverWorkSignals;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Terminals\Data\TerminalUpdateData;
use Domain\Terminals\Enums\UpdateQuestion;
use Domain\Terminals\Events\TerminalUpdateChanged;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\TerminalUpdateLog;
use Generator;

#[Handles(AskAboutTerminalUpdatesCommand::class)]
final readonly class AskAboutTerminalUpdatesHandler extends CommandHandler
{
    public function __construct(
        private TerminalUpdateLog $terminals,
        private DriverWorkSignals $signals,
    ) {}

    /**
     * Requests the question once, and has a terminal that waits for work get it at once.
     *
     * @param  TerminalChat  $terminalChat
     * @return Generator<int, TerminalUpdateChanged, mixed, TerminalChat>
     */
    public function handle(TerminalChat $terminalChat): Generator
    {
        $notAsked = $this->terminals->stateOf($terminalChat->driver_run_id)
            ->filter(static fn (TerminalUpdateData $state): bool => $state->question->is(UpdateQuestion::NotAsked));

        foreach ($notAsked as $state) {
            $this->terminals->note($terminalChat->driver_run_id, $state->withQuestion(UpdateQuestion::Asked));

            $this->signals->changedForRun($terminalChat->driver_run_id);

            yield TerminalUpdateChanged::of($terminalChat->asResource());
        }

        return $terminalChat;
    }
}
