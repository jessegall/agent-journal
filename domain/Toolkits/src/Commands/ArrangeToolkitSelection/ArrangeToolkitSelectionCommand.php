<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\ArrangeToolkitSelection;

use App\Engine\Bus\Command;
use Domain\Toolkits\Data\ArrangeToolkitSelectionData;

/**
 * Keeps the order a person gave the toolkits of a profile's image, which changes nothing for agents.
 */
final readonly class ArrangeToolkitSelectionCommand extends Command
{
    public function __construct(public string $profileId, public ArrangeToolkitSelectionData $data) {}
}
