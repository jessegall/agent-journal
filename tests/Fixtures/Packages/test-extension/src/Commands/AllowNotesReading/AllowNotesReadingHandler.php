<?php

declare(strict_types=1);

namespace Domain\TestExtension\Commands\AllowNotesReading;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Plans\Contracts\PlansApi;
use Domain\Plans\PlansDomain;
use Domain\TestExtension\Commands\CreateTestNote\CreateTestNoteCommand;
use Domain\TestExtension\Data\AllowNotesReadingData;
use Domain\TestExtension\Data\CreateNoteData;
use Domain\TestExtension\Models\Note;

#[Handles(AllowNotesReadingCommand::class)]
#[RequiresOptionalDomain(PlansDomain::class)]
final readonly class AllowNotesReadingHandler extends CommandHandler
{
    public function __construct(private PlansApi $plans, private CommandBus $commands) {}

    /**
     * Keeps the yes, and creates a note with its id, which the plan is written with later.
     */
    public function handle(AllowNotesReadingData $data): void
    {
        $id = $this->plans->approveAhead(RecordReference::to(Note::class, $data->note));
        $line = __('test_extension.note_of_approval', ['approval' => $id]);

        $this->commands->dispatch(new CreateTestNoteCommand(CreateNoteData::new($line)));
    }
}
