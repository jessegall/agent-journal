<?php

declare(strict_types=1);

namespace App\Engine\Bus;

/**
 * Runs one command: a public handle() method whose parameters the bus binds, and that only calls models.
 */
abstract readonly class CommandHandler {}
