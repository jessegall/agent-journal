<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\CreateToolkitImage;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Enums\PageAccess;
use App\Engine\Bus\Enums\PageOutcome;
use Domain\Toolkits\Data\CreateToolkitImageData;
use Domain\Toolkits\Resources\ToolkitImageResource;

/**
 * Makes an image.
 *
 * @extends Command<ToolkitImageResource>
 */
#[PageCommand(PageAccess::Everyone, PageOutcome::NewRecord)]
final readonly class CreateToolkitImageCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(public CreateToolkitImageData $data) {}
}
