<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Commands\Support;

use App\Deprecated\Bus\Contracts\CommandHandler;

/**
 * The base of every Sharing handler.
 *
 * @deprecated
 */
abstract readonly class SharingCommandHandler implements CommandHandler {}
