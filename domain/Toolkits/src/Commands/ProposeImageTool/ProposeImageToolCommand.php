<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\ProposeImageTool;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Toolkits\Data\ProposeImageToolData;
use Domain\Toolkits\Models\ToolkitImage;
use Domain\Toolkits\Resources\ToolkitImageProposalResource;

/**
 * An agent proposes a tool of Dockerfile lines for an image, for a user to approve.
 *
 * @extends Command<ToolkitImageProposalResource>
 */
#[Policy(ToolkitImage::class, Authorize::Read)]
final readonly class ProposeImageToolCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(ToolkitImage::class)]
        public string $imageId,
        public ProposeImageToolData $data,
    ) {}
}
