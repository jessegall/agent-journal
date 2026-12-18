<?php

declare(strict_types=1);

namespace Tests\Fixtures\CommandReturns;

use App\Engine\Bus\Command;

/**
 * Removes a shelf.
 *
 * @extends Command<null>
 */
final readonly class RemoveShelfCommand extends Command {}
