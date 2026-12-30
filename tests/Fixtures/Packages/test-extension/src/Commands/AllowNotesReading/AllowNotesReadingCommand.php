<?php

declare(strict_types=1);

namespace Domain\TestExtension\Commands\AllowNotesReading;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Command;
use App\Engine\Bus\Enums\PageAccess;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Plans\PlansDomain;
use Domain\TestExtension\Data\AllowNotesReadingData;

/**
 * Says yes, about a note, to a plan an agent writes later, as the user who presses the button.
 *
 * @extends Command<string>
 */
#[Atomic]
#[PageCommand(PageAccess::Everyone)]
#[RequiresOptionalDomain(PlansDomain::class)]
final readonly class AllowNotesReadingCommand extends Command
{
    public function __construct(public AllowNotesReadingData $data) {}
}
