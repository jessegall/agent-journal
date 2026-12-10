<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\CommandValidation\Commands\MutableLabeledItem;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Command;
use Tests\Fixtures\Bus\CommandValidation\Data\MutableLabel;
use Tests\Fixtures\Bus\Policies\FixturePolicy;

/**
 * A command carrying a MutableLabel.
 *
 * @extends Command<int>
 */
#[Authorize(FixturePolicy::class, AccessType::Update)]
final readonly class MutableLabelledItemCommand extends Command
{
    public function __construct(public MutableLabel $label) {}
}
