<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\CommandValidation\Commands\LimitedItem;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Command;
use Tests\Fixtures\Bus\Policies\FixturePolicy;

/**
 * A command whose text, number and list each carry a limit.
 *
 * @extends Command<mixed>
 */
#[Authorize(FixturePolicy::class, AccessType::Update)]
final readonly class LimitedItemCommand extends Command
{
    /**
     * @param  list<string>  $tags
     */
    public function __construct(
        public string $label,
        public int $count,
        public array $tags,
        public string $note = '',
    ) {}
}
