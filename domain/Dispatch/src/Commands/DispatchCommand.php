<?php

declare(strict_types=1);

namespace Domain\Dispatch\Commands;

use App\Engine\Bus\Command;

/**
 * The base of every command that starts a subagent.
 */
abstract readonly class DispatchCommand extends Command {}
