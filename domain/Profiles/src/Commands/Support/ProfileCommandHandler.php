<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\Support;

use App\Deprecated\Bus\Contracts\CommandHandler;

/**
 * The base of every command handler of the Profiles domain.
 *
 * @deprecated
 */
abstract readonly class ProfileCommandHandler implements CommandHandler {}
