<?php

declare(strict_types=1);

namespace Domain\Rules\Commands;

use App\Engine\Bus\Command;

/**
 * The base of every command on a rule.
 *
 * @template TReturn = mixed
 *
 * @extends Command<TReturn>
 */
abstract readonly class RuleCommand extends Command {}
