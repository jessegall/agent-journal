<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\CommandValidation\Commands\UnreadableRuleItem;

use App\Deprecated\Bus\Command;

/**
 * A command with a validation attribute whose argument no rule can be made of.
 *
 * @extends Command<mixed>
 */
final readonly class UnreadableRuleItemCommand extends Command
{
    public function __construct(
        /**
         * @phpstan-ignore argument.type (wrong on purpose: the registry must refuse a rule it cannot read)
         */
        public int $count,
    ) {}
}
