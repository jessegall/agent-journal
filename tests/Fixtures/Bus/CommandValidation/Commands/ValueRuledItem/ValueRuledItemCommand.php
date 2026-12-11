<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\CommandValidation\Commands\ValueRuledItem;

use App\Deprecated\Bus\Command;
use Tests\Fixtures\Bus\CommandValidation\Data\RuledLabel;

/**
 * A command carrying a value whose property has a validation attribute.
 *
 * @extends Command<mixed>
 */
final readonly class ValueRuledItemCommand extends Command
{
    public function __construct(public RuledLabel $label) {}
}
