<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\DeleteToolkitImage;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Enums\PageOutcome;
use Domain\Toolkits\Models\ToolkitImage;

/**
 * Deletes an image no profile picks any more; an agent that already runs on it keeps its container.
 *
 * @extends Command<null>
 */
#[PageCommand(outcome: PageOutcome::List)]
#[Policy(ToolkitImage::class, Authorize::Delete)]
final readonly class DeleteToolkitImageCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(ToolkitImage::class)]
        public string $imageId,
    ) {}
}
