<?php

declare(strict_types=1);

namespace Domain\TestExtension\Commands\AllowNotesReading;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Plans\Contracts\PlansApi;
use Domain\Plans\PlansDomain;
use Domain\TestExtension\Data\AllowNotesReadingData;
use Domain\TestExtension\Models\Note;

#[Handles(AllowNotesReadingCommand::class)]
#[RequiresOptionalDomain(PlansDomain::class)]
final readonly class AllowNotesReadingHandler extends CommandHandler
{
    public function __construct(private PlansApi $plans) {}

    /**
     * Gives the id of the yes, which the plan is written with later.
     */
    public function handle(AllowNotesReadingData $data): string
    {
        return $this->plans->approveAhead(RecordReference::to(Note::class, $data->note));
    }
}
