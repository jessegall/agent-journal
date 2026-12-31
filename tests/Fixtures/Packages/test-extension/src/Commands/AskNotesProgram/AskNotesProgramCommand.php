<?php

declare(strict_types=1);

namespace Domain\TestExtension\Commands\AskNotesProgram;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Command;
use App\Engine\Bus\Enums\PageAccess;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\TestExtension\Data\AskNotesProgramData;
use Domain\Toolkits\ToolkitsDomain;

/**
 * Asks for a program of the catalogue for an agent, once a user switched that on.
 *
 * @extends Command<null>
 */
#[Atomic]
#[PageCommand(PageAccess::Everyone)]
#[RequiresOptionalDomain(ToolkitsDomain::class)]
final readonly class AskNotesProgramCommand extends Command
{
    public function __construct(public AskNotesProgramData $data) {}
}
