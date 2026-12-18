<?php

declare(strict_types=1);

namespace Domain\Projects\Commands;

use App\Engine\Bus\Command;

/**
 * The base of every command on what is left of a deleted project.
 *
 * @template TReturn = mixed
 *
 * @extends Command<TReturn>
 */
abstract readonly class ProjectLeftoverCommand extends Command {}
