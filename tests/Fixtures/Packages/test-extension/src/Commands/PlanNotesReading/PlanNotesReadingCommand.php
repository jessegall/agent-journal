<?php

declare(strict_types=1);

namespace Domain\TestExtension\Commands\PlanNotesReading;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Command;
use App\Engine\Bus\Enums\PageAccess;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Plans\PlansDomain;
use Domain\TestExtension\Data\PlanNotesReadingData;

/**
 * Writes a plan for an agent to read the notes, on the yes of the user who presses the button.
 *
 * @extends Command<null>
 */
#[Atomic]
#[PageCommand(PageAccess::Everyone)]
#[RequiresOptionalDomain(PlansDomain::class)]
final readonly class PlanNotesReadingCommand extends Command
{
    public function __construct(public PlanNotesReadingData $data) {}
}
