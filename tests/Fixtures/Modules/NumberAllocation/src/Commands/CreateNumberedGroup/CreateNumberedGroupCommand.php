<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\NumberAllocation\Commands\CreateNumberedGroup;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Command;
use Tests\Fixtures\Modules\NumberAllocation\Policies\NumberAllocationPolicy;

/**
 * Opens a group and answers its id.
 *
 * @extends Command<string>
 */
#[Authorize(NumberAllocationPolicy::class, AccessType::Create)]
final readonly class CreateNumberedGroupCommand extends Command
{
    public function __construct(public string $title) {}
}
