<?php

declare(strict_types=1);

namespace App\Deprecated\Access\Commands\Support;

use App\Deprecated\Bus\Contracts\CommandHandler;

/**
 * The base every command handler of Access extends.
 *
 * @deprecated
 */
abstract readonly class AccessCommandHandler implements CommandHandler {}
