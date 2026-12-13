<?php

declare(strict_types=1);

namespace App\Engine\Projects\Commands;

use App\Engine\Bus\Command;

/**
 * The base of every command on what is left of a deleted project.
 */
abstract readonly class ProjectLeftoverCommand extends Command {}
