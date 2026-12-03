<?php

declare(strict_types=1);

namespace App\Agents\Commands\MarkSubagentOriginsDelivered;

use App\Agents\Enums\AccessType;
use App\Agents\Policies\AgentPolicy;
use App\Bus\Attributes\Authorize;
use App\Support\Command;

/**
 * A turn whose prompt the driver handed in delivered the work it carried: each delegated job's origin among it counts
 * as delivered; work of any other kind is left alone.
 *
 * @extends Command<null>
 */
#[Authorize(AgentPolicy::class, AccessType::Edit)]
final readonly class MarkSubagentOriginsDeliveredCommand extends Command
{
    /**
     * @param  list<string>  $workKeys
     */
    public function __construct(public array $workKeys) {}
}
