<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\BuildToolkitImage;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Toolkits\Models\ToolkitImage;
use Domain\Toolkits\Resources\ToolkitImageResource;

/**
 * Builds an image's toolkits as they are now; agents keep its last good build until this one is ready.
 *
 * @extends Command<ToolkitImageResource>
 */
#[PageCommand]
#[Policy(ToolkitImage::class, Authorize::Read)]
final readonly class BuildToolkitImageCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(ToolkitImage::class)]
        public string $imageId,
    ) {}
}
