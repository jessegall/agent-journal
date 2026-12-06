<?php

declare(strict_types=1);

namespace App\Projects\Contracts;

use App\Projects\ProjectEntity;

/**
 * A command of the Projects subject: connecting, exporting, removing and handing out projects and their folders.
 */
interface ProjectCommand extends ProjectEntity {}
