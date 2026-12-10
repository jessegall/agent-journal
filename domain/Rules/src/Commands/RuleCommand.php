<?php

declare(strict_types=1);

namespace Domain\Rules\Commands;

use App\Engine\Bus\Command;

/**
 * The base of every command on a rule.
 */
abstract readonly class RuleCommand extends Command {}
