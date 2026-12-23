<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\MeasureProcessLine;

use App\Engine\Bus\Command;

/**
 * Measures how long each agent waits in line for a place to run a process.
 *
 * @extends Command<null>
 */
final readonly class MeasureProcessLineCommand extends Command {}
