<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\OpenProcessCard;

use App\Bus\Attributes\RunContext;
use App\Bus\Enums\CommandEntry;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Domain\Chat\Models\ProcessCard;

#[RunContext(CommandEntry::Application, 'fact delivery')]
/**
 * Makes the run's card in the chat its fact names.
 */
final readonly class OpenProcessCardHandler extends ChatCommandHandler
{
    public function handle(OpenProcessCardCommand $command): ProcessCard
    {
        return ProcessCard::create($command->runId, $command->address);
    }
}
