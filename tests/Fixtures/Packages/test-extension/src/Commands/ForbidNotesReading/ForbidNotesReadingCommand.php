<?php

declare(strict_types=1);

namespace Domain\TestExtension\Commands\ForbidNotesReading;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Command;
use App\Engine\Bus\Enums\PageAccess;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Plans\PlansDomain;
use Domain\TestExtension\Data\ForbidNotesReadingData;

/**
 * Takes back the yes to a plan, as the user who presses the button.
 *
 * @extends Command<null>
 */
#[Atomic]
#[PageCommand(PageAccess::Everyone)]
#[RequiresOptionalDomain(PlansDomain::class)]
final readonly class ForbidNotesReadingCommand extends Command
{
    public function __construct(public ForbidNotesReadingData $data) {}
}
