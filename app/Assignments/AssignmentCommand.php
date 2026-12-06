<?php

declare(strict_types=1);

namespace App\Assignments;

use App\Bus\Command;
use App\Bus\CommandEntity;

/**
 * The base every command of the Assignments domain extends.
 *
 * @template TResult
 *
 * @extends Command<TResult>
 */
abstract readonly class AssignmentCommand extends Command implements AssignmentEntity, CommandEntity {}
