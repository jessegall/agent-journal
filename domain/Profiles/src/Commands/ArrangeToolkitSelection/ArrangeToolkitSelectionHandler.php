<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\ArrangeToolkitSelection;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Profiles\Data\ArrangeToolkitSelectionData;
use Domain\Profiles\Exceptions\ProfileRefused;
use Domain\Profiles\Models\ToolkitSelection;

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
     * @throws ProfileRefused
     */
    public function handle(ArrangeToolkitSelectionCommand $command, ArrangeToolkitSelectionData $data): ToolkitSelection
    {
        $selection = ToolkitSelection::query()
            ->forProfile($command->profileId)
            ->active()
            ->lockForUpdate()
            ->option()
            ->getOrThrow(ProfileRefused::toolkitsUnavailable());

        $selection->arrange($data);

        return $selection;
    }
}
