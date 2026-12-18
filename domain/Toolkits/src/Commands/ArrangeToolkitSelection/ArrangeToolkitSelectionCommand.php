<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\ArrangeToolkitSelection;

use App\Engine\Bus\Command;
use Domain\Toolkits\Data\ArrangeToolkitSelectionData;
use Domain\Toolkits\Resources\ToolkitSelectionResource;

/**
 * Keeps the order a user gave the toolkits of a profile's image, which changes nothing for agents.
 *
 * @extends Command<ToolkitSelectionResource>
 */
final readonly class ArrangeToolkitSelectionCommand extends Command
{
    public function __construct(public string $profileId, public ArrangeToolkitSelectionData $data) {}
}
