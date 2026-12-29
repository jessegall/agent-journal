<?php

declare(strict_types=1);

namespace Domain\TestExtension\Commands\ExtendNotesReading;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Command;
use App\Engine\Bus\Enums\PageAccess;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Plans\PlansDomain;
use Domain\TestExtension\Data\ExtendNotesReadingData;

/**
 * Adds a second look at the notes to a plan: a task in its phase, and a phase to report in.
 *
 * @extends Command<null>
 */
#[Atomic]
#[PageCommand(PageAccess::Everyone)]
#[RequiresOptionalDomain(PlansDomain::class)]
final readonly class ExtendNotesReadingCommand extends Command
{
    public function __construct(public ExtendNotesReadingData $data) {}
}
