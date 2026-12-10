<?php

declare(strict_types=1);

namespace App\Deprecated\Assignments;

use App\Deprecated\Bus\Command;

/**
 * The base every command of the Assignments domain extends.
 *
 * @template TResult
 *
 * @extends Command<TResult>
 *
 * @deprecated
 */
abstract readonly class AssignmentCommand extends Command {}
