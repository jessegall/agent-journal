<?php

declare(strict_types=1);

namespace App\Records;

use App\Bus\Command;
use App\Bus\CommandEntity;

/**
 * The base every command of the Records domain extends.
 *
 * @template TResult
 *
 * @extends Command<TResult>
 */
abstract readonly class RecordCommand extends Command implements CommandEntity, RecordEntity {}
