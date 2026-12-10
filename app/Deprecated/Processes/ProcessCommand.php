<?php

declare(strict_types=1);

namespace App\Deprecated\Processes;

use App\Deprecated\Bus\Command;

/**
 * The base every command of the Processes domain extends.
 *
 * @template TResult
 *
 * @extends Command<TResult>
 *
 * @deprecated
 */
abstract readonly class ProcessCommand extends Command {}
