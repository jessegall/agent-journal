<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\ReconcileToolkitSelection;

use App\Engine\Bus\Contracts\InternalCommand;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Toolkits\Commands\CatalogueCommand;
use Domain\Toolkits\Dto\TargetObservation;
use Domain\Toolkits\Resources\ToolkitSelectionResource;

/**
 * Brings a profile's selection in line with its profile and its target: retires it for a profile that is gone, and
 * requests the build its applied choice needs on the profile's driver.
 *
 * @extends CatalogueCommand<list<ToolkitSelectionResource>>
 */
final readonly class ReconcileToolkitSelectionCommand extends CatalogueCommand implements InternalCommand
{
    /**
     * @param  string  $profileId
     * @param  Option<TargetObservation>  $observation  what Docker showed of the target, when the reconcile follows an observation
     */
    public function __construct(
        public string $profileId,
        public Option $observation = new None(),
    ) {}
}
