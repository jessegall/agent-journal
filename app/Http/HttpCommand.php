<?php

declare(strict_types=1);

namespace App\Http;

use App\Bus\Command;

/**
 * The base every command of the Http domain extends.
 *
 * @template TResult
 *
 * @extends Command<TResult>
 */
abstract readonly class HttpCommand extends Command implements HttpEntity {}
