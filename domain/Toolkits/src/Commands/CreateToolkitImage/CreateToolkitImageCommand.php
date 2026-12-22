<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\CreateToolkitImage;

use App\Engine\Bus\Command;
use Domain\Toolkits\Data\CreateToolkitImageData;
use Domain\Toolkits\Resources\ToolkitImageResource;

/**
 * Makes an image.
 *
 * @extends Command<ToolkitImageResource>
 */
final readonly class CreateToolkitImageCommand extends Command
{
    public function __construct(public CreateToolkitImageData $data) {}
}
