<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\ArrangeToolkitSelection;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Toolkits\Data\ArrangeToolkitSelectionData;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Models\ToolkitSelection;

#[Handles(ArrangeToolkitSelectionCommand::class)]
final readonly class ArrangeToolkitSelectionHandler extends CommandHandler
{
    /**
     * Keeps the order on the profile's selection.
     *
     * @param  ArrangeToolkitSelectionCommand  $command
     * @param  ArrangeToolkitSelectionData  $data
     * @return ToolkitSelection
     *
     * @throws ToolkitRefused
     */
    public function handle(ArrangeToolkitSelectionCommand $command, ArrangeToolkitSelectionData $data): ToolkitSelection
    {
        $selection = ToolkitSelection::query()
            ->forProfile($command->profileId)
            ->active()
            ->lockForUpdate()
            ->option()
            ->getOrThrow(ToolkitRefused::profileUnavailable());

        $selection->arrange($data);

        return $selection;
    }
}
