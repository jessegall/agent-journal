<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\CommandReturns;

use App\Engine\Bus\Command;

/**
 * A command about one shelf.
 */
abstract readonly class ShelfCommand extends Command {}
