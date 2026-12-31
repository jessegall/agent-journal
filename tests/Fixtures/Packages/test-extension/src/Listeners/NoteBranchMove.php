<?php

declare(strict_types=1);

namespace Domain\TestExtension\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Projects\Events\ProjectBranchMoveAnswered;
use Domain\Projects\ProjectsDomain;
use Domain\TestExtension\Commands\CreateTestNote\CreateTestNoteCommand;
use Domain\TestExtension\Data\CreateNoteData;

/**
 * Creates a note of what came of each move of a branch.
 */
#[RequiresOptionalDomain(ProjectsDomain::class)]
final readonly class NoteBranchMove
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Creates the note of the answered move.
     */
    public function handle(ProjectBranchMoveAnswered $answer): void
    {
        $line = __('test_extension.note_of_branch_move', [
            'branch' => $answer->branch,
            'outcome' => $answer->outcome->value,
        ]);

        $this->commands->dispatch(new CreateTestNoteCommand(CreateNoteData::new($line)));
    }
}
