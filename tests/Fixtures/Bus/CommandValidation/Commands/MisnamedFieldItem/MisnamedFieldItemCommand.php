<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\CommandValidation\Commands\MisnamedFieldItem;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Bus\Command;
use Spatie\LaravelData\Attributes\Validation\RequiredWithout;
use Tests\Fixtures\Bus\Policies\FixturePolicy;

/**
 * A command with a rule naming a field it does not have.
 *
 * @extends Command<mixed>
 */
#[HandledBy(MisnamedFieldItemHandler::class)]
#[Authorize(FixturePolicy::class, AccessType::Edit)]
final readonly class MisnamedFieldItemCommand extends Command
{
    public function __construct(
        #[RequiredWithout('breif')]
        public string|null $title = null,
        public string|null $brief = null,
    ) {}
}
