<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing;

use App\Deprecated\Bus\Command;

/**
 * The base every command of the Sharing domain extends.
 *
 * @template TResult
 *
 * @extends Command<TResult>
 *
 * @deprecated
 */
abstract readonly class SharingCommand extends Command {}
