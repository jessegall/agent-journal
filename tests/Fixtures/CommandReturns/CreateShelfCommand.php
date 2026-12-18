<?php

declare(strict_types=1);

namespace Tests\Fixtures\CommandReturns;

use App\Engine\Bus\Command;

/**
 * Creates a shelf, and says nothing of what it gives back.
 */
final readonly class CreateShelfCommand extends Command {}
