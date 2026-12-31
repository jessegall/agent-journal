<?php

declare(strict_types=1);

namespace Domain\TestExtension\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\TestExtension\Commands\CreateTestNote\CreateTestNoteCommand;
use Domain\TestExtension\Data\CreateNoteData;
use Domain\Toolkits\Events\AgentProgramAnswered;
use Domain\Toolkits\ToolkitsDomain;
use Illuminate\Support\Str;

/**
 * Creates a note of what came of each program asked for.
 */
#[RequiresOptionalDomain(ToolkitsDomain::class)]
final readonly class NoteProgramAnswered
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Creates the note of the answer.
     */
    public function handle(AgentProgramAnswered $answer): void
    {
        $outcome = $answer->failure->getOrElse(__('test_extension.program_ready'));
        $line = __('test_extension.note_of_program', ['program' => $answer->program, 'outcome' => $outcome]);

        $this->commands->dispatch(new CreateTestNoteCommand(CreateNoteData::new(Str::limit($line, 190))));
    }
}
