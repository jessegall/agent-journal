<?php

declare(strict_types=1);

namespace App\Sharing;

use App\Bus\Command;
use App\Bus\CommandEntity;

/**
 * The base every command of the Sharing domain extends.
 *
 * @template TResult
 *
 * @extends Command<TResult>
 */
abstract readonly class SharingCommand extends Command implements CommandEntity, SharingEntity {}
