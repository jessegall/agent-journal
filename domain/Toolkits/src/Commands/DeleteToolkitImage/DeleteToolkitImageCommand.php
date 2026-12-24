<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\DeleteToolkitImage;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Bus\Enums\PageAccess;
use App\Engine\Bus\Enums\PageOutcome;
use Domain\Toolkits\Models\ToolkitImage;

/**
 * Deletes an image no profile picks any more; an agent that already runs on it keeps its container.
 *
 * @extends Command<null>
 */
#[PageCommand(PageAccess::Everyone, PageOutcome::List)]
final readonly class DeleteToolkitImageCommand extends Command
{
    public function __construct(
        #[Target(ToolkitImage::class)]
        public string $imageId,
    ) {}
}
