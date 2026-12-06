<?php

declare(strict_types=1);

namespace Tests\Fixtures\CommandGroups\Pins;

use App\Bus\Command;
use App\Bus\CommandEntity;

/**
 * The pins subject's base command, which wrongly belongs to no PinEntity.
 *
 * @template TResult
 *
 * @extends Command<TResult>
 */
abstract readonly class PinCommand extends Command implements CommandEntity {}
