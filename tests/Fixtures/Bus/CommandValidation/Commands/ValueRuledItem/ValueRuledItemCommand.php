<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\CommandValidation\Commands\ValueRuledItem;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Command;
use Tests\Fixtures\Bus\CommandValidation\Data\RuledLabel;
use Tests\Fixtures\Bus\Policies\FixturePolicy;

/**
 * A command carrying a value whose property has a validation attribute.
 *
 * @extends Command<mixed>
 */
#[Authorize(FixturePolicy::class, AccessType::Update)]
final readonly class ValueRuledItemCommand extends Command
{
    public function __construct(public RuledLabel $label) {}
}
