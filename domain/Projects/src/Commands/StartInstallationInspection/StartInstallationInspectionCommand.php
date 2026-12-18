<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\StartInstallationInspection;

use Domain\Projects\Commands\ProjectCommand;

/**
 * Has the volumes of the installation checked, outside the request.
 *
 * @extends ProjectCommand<null>
 */
final readonly class StartInstallationInspectionCommand extends ProjectCommand {}
