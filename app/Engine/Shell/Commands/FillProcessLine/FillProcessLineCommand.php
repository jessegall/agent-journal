<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\FillProcessLine;

use App\Engine\Bus\Command;

/**
 * Starts the waiting processes for which there is a place.
 *
 * @extends Command<null>
 */
final readonly class FillProcessLineCommand extends Command {}
