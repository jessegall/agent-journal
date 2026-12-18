<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\CommandReturns;

use App\Engine\Bus\Command;
use App\Engine\Options\Option;

/**
 * Finds a shelf, and says it gives the model where the bus gives its resource.
 *
 * @extends Command<Option<ShelfResource>>
 */
final readonly class FindShelfCommand extends Command {}
