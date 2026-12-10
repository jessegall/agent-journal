<?php

declare(strict_types=1);

namespace Domain\Sequences;

use App\Deprecated\Bus\Command;

/**
 * The base every command of the Sequences domain extends.
 *
 * @template TResult
 *
 * @extends Command<TResult>
 *
 * @deprecated
 */
abstract readonly class SequenceCommand extends Command {}
