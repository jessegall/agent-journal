<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands;

use App\Engine\Bus\Command;

/**
 * The base of every command on a script.
 */
abstract readonly class ScriptCommand extends Command {}
