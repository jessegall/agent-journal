<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Bus\Command;

/**
 * Dispatches another command from inside its handler, which the bus refuses.
 *
 * @extends Command<null>
 */
final readonly class NestCommand extends Command {}
