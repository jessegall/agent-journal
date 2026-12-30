<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\DeleteDraftsInPlace;

use App\Engine\Bus\Attributes\InternalCommand;
use Domain\Automation\Commands\AutomationCommand;

/**
 * Deletes every draft of a place that is gone, with the runs they were tried with.
 *
 * @extends AutomationCommand<null>
 */
#[InternalCommand]
final readonly class DeleteDraftsInPlaceCommand extends AutomationCommand
{
    public function __construct(public string $place) {}
}
