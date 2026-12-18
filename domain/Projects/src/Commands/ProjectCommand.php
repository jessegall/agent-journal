<?php

declare(strict_types=1);

namespace Domain\Projects\Commands;

use App\Engine\Bus\Command;

/**
 * The base of every command on a project.
 *
 * @template TReturn = mixed
 *
 * @extends Command<TReturn>
 */
abstract readonly class ProjectCommand extends Command {}
