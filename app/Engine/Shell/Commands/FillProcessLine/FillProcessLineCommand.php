<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\FillProcessLine;

use App\Engine\Bus\Attributes\SerializedBy;
use App\Engine\Bus\Command;
use App\Engine\Shell\Models\Process;

/**
 * Starts the waiting processes for which there is a place.
 *
 * @extends Command<null>
 */
#[SerializedBy(Process::class)]
final readonly class FillProcessLineCommand extends Command {}
