<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\Support;

use App\Bus\Contracts\CommandHandler;

/**
 * The base of every command handler of the Profiles domain.
 */
abstract readonly class ProfileCommandHandler implements CommandHandler {}
