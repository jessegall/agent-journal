<?php

declare(strict_types=1);

namespace App\Deprecated\Records;

use App\Deprecated\Bus\Command;

/**
 * The base every command of the Records domain extends.
 *
 * @template TResult
 *
 * @extends Command<TResult>
 *
 * @deprecated
 */
abstract readonly class RecordCommand extends Command {}
