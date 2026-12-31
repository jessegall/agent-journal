<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use App\Engine\Domains\Contracts\ResultFormat;
use Domain\Core\Agents;
use Illuminate\Container\Attributes\Bind;

/**
 * Gives the ids of the actors that start for one inbox and do not read its message yet.
 *
 * @extends ResultFormat<list<string>>
 */
#[Bind(Agents\StartingAgents::class)]
interface StartingAgents extends ResultFormat
{
    /**
     * Those that start for the inbox.
     */
    public function forInbox(string $inboxId): self;
}
