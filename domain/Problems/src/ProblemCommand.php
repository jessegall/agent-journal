<?php

declare(strict_types=1);

namespace Domain\Problems;

use App\Bus\Command;

/**
 * The base every command of the Problems domain extends.
 *
 * @template TResult
 *
 * @extends Command<TResult>
 */
abstract readonly class ProblemCommand extends Command implements ProblemEntity {}
