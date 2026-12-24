<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands;

use App\Engine\Bus\Command;

/**
 * The base of every command on the tunnel other journals reach this one through.
 *
 * @template TReturn = mixed
 *
 * @extends Command<TReturn>
 */
abstract readonly class JournalTunnelCommand extends Command {}
