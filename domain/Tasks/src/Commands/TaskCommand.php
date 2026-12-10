<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands;

use App\Engine\Bus\Command;

/**
 * The base of every command on a task or its log.
 */
abstract readonly class TaskCommand extends Command {}
