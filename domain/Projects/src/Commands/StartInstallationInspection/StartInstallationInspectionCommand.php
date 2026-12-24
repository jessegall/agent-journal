<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\StartInstallationInspection;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Enums\PageAccess;
use Domain\Projects\Commands\ProjectCommand;

/**
 * Has the volumes of the installation checked, outside the request.
 *
 * @extends ProjectCommand<null>
 */
#[PageCommand(PageAccess::Owners)]
final readonly class StartInstallationInspectionCommand extends ProjectCommand {}
