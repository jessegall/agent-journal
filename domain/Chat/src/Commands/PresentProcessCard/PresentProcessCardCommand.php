<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\PresentProcessCard;

use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Attributes\HandledBy;
use App\Bus\Enums\CommandEntry;
use Domain\Chat\ChatCommand;
use Domain\Chat\Enums\RunPresentation;

/**
 * Shows a process run's card as the run now stands. Only the listener of the run's facts runs it, once it decided the
 * card should change.
 *
 * @extends ChatCommand<null>
 */
#[HandledBy(PresentProcessCardHandler::class)]
#[CommandEntryAttribute(CommandEntry::Application, 'fact delivery')]
final readonly class PresentProcessCardCommand extends ChatCommand
{
    public function __construct(public string $runId, public RunPresentation $next) {}
}
