<?php

declare(strict_types=1);

namespace App\Projects;

use App\Bus\Command;

/**
 * The base every command of the Projects domain extends.
 *
 * @template TResult
 *
 * @extends Command<TResult>
 */
abstract readonly class ProjectCommand extends Command implements ProjectEntity {}
