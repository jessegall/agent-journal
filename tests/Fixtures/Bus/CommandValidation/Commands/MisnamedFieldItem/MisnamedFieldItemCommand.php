<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\CommandValidation\Commands\MisnamedFieldItem;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Command;
use Tests\Fixtures\Bus\Policies\FixturePolicy;

/**
 * A command with a rule naming a field it does not have.
 *
 * @extends Command<mixed>
 */
#[Authorize(FixturePolicy::class, AccessType::Update)]
final readonly class MisnamedFieldItemCommand extends Command
{
    public function __construct(
        public string|null $title = null,
        public string|null $brief = null,
    ) {}
}
