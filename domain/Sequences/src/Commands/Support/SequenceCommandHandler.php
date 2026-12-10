<?php

declare(strict_types=1);

namespace Domain\Sequences\Commands\Support;

use App\Deprecated\Bus\Contracts\CommandHandler;

/**
 * The base of every Sequences handler.
 *
 * @deprecated
 */
abstract readonly class SequenceCommandHandler implements CommandHandler {}
