<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\Support;

use App\Bus\Contracts\CommandHandler;

/**
 * The base of every command handler of the Scripts domain.
 */
abstract readonly class ScriptCommandHandler implements CommandHandler {}
