<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\CommandReturns;

use App\Engine\Bus\Command;

/**
 * Creates a shelf, and says nothing of what it gives back.
 *
 * @extends Command<ShelfResource>
 */
final readonly class CreateShelfCommand extends Command {}
