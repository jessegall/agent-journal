<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures\SameName\Right;

use App\Engine\Bus\Command;

/**
 * Counts the shelves; a command of the same short name stands in the other folder.
 *
 * @extends Command<int>
 */
final readonly class CountShelvesCommand extends Command {}
