<?php

declare(strict_types=1);

namespace Domain\Sequences;

use App\Bus\Command;
use App\Bus\CommandEntity;

/**
 * The base every command of the Sequences domain extends.
 *
 * @template TResult
 *
 * @extends Command<TResult>
 */
abstract readonly class SequenceCommand extends Command implements CommandEntity, SequenceEntity {}
