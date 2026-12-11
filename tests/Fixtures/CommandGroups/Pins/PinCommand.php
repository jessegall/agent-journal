<?php

declare(strict_types=1);

namespace Tests\Fixtures\CommandGroups\Pins;

use App\Deprecated\Bus\Command;

/**
 * The pins subject's base command.
 *
 * @template TResult
 *
 * @extends Command<TResult>
 */
abstract readonly class PinCommand extends Command {}
