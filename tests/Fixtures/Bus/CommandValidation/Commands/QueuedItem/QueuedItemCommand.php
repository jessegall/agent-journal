<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\CommandValidation\Commands\QueuedItem;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Command;
use Illuminate\Contracts\Queue\ShouldQueue;
use Tests\Fixtures\Bus\Policies\FixturePolicy;

/**
 * @extends Command<mixed>
 */
#[Authorize(FixturePolicy::class, AccessType::Update)]
final readonly class QueuedItemCommand extends Command implements ShouldQueue
{
    public function __construct() {}
}
