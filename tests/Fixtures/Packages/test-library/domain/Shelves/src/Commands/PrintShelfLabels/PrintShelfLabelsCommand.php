<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Shelves\Commands\PrintShelfLabels;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Command;
use App\Engine\Bus\Enums\PageAccess;

/**
 * Prints the labels of the shelves.
 *
 * @extends Command<null>
 */
#[PageCommand(PageAccess::Everyone)]
final readonly class PrintShelfLabelsCommand extends Command {}
