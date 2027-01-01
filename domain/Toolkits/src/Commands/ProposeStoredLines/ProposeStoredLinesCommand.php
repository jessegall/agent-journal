<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\ProposeStoredLines;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use Domain\Toolkits\Models\ToolkitImage;
use Domain\Toolkits\Resources\ToolkitImageProposalResource;

/**
 * The journal proposes the stored lines of a step for an image, for a user to approve.
 *
 * @extends Command<ToolkitImageProposalResource>
 */
final readonly class ProposeStoredLinesCommand extends Command
{
    public function __construct(
        #[Target(ToolkitImage::class)]
        public string $imageId,
        public string $stepKey,
        public int $version,
    ) {}
}
