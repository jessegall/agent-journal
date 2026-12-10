<?php

declare(strict_types=1);

namespace Domain\Problems\Commands\Support;

use App\Bus\Contracts\CommandHandler;

/**
 * The base of every command handler of the Problems domain.
 *
 * @deprecated
 */
abstract readonly class ProblemCommandHandler implements CommandHandler {}
