<?php

declare(strict_types=1);

namespace App\Deprecated\Projects;

use App\Deprecated\Bus\Command;

/**
 * The base every command of the Projects domain extends.
 *
 * @template TResult
 *
 * @extends Command<TResult>
 *
 * @deprecated
 */
abstract readonly class ProjectCommand extends Command {}
