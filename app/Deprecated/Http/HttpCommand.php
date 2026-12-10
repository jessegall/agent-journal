<?php

declare(strict_types=1);

namespace App\Deprecated\Http;

use App\Deprecated\Bus\Command;

/**
 * The base every command of the Http domain extends.
 *
 * @template TResult
 *
 * @extends Command<TResult>
 *
 * @deprecated
 */
abstract readonly class HttpCommand extends Command {}
