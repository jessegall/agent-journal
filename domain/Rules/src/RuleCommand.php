<?php

declare(strict_types=1);

namespace Domain\Rules;

use App\Bus\Command;

/**
 * The base every command of the Rules domain extends.
 *
 * @template TResult
 *
 * @extends Command<TResult>
 */
abstract readonly class RuleCommand extends Command implements RuleEntity {}
