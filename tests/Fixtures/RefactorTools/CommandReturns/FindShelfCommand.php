<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\CommandReturns;

use App\Engine\Bus\Command;

/**
 * Finds a shelf, and says it gives the model where the bus gives its resource.
 *
 * @extends Command<Shelf>
 */
final readonly class FindShelfCommand extends Command {}
