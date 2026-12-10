<?php

declare(strict_types=1);

namespace Domain\Memory\Commands\Support;

use App\Bus\Contracts\CommandHandler;

/**
 * The base of every Memory handler; editing keeps its own revision check.
 *
 * @deprecated
 */
abstract readonly class MemoryCommandHandler implements CommandHandler {}
