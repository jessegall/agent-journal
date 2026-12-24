<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\CreateToolkitImage;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Command;
use App\Engine\Bus\Enums\PageAccess;
use Domain\Toolkits\Data\CreateToolkitImageData;
use Domain\Toolkits\Resources\ToolkitImageResource;

/**
 * Makes an image.
 *
 * @extends Command<ToolkitImageResource>
 */
#[PageCommand(PageAccess::Everyone)]
final readonly class CreateToolkitImageCommand extends Command
{
    public function __construct(public CreateToolkitImageData $data) {}
}
