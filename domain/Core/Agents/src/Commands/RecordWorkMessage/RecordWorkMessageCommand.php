<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\RecordWorkMessage;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Agents\Dto\WorkWords;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Resources\WorkMessageResource;

/**
 * Keeps what a child agent and its agent wrote each other; only what the journal sees of the two sends it.
 *
 * @extends Command<WorkMessageResource>
 */
#[InternalCommand]
final readonly class RecordWorkMessageCommand extends Command
{
    /**
     * @param  string  $agentId
     * @param  WorkWords  $words
     * @param  string  $subject
     * @param  Option<string>  $bulkId  the same for each message of one that went to several agents; none for one alone
     */
    public function __construct(
        #[Target(Agent::class)]
        public string $agentId,
        public WorkWords $words,
        public string $subject,
        public Option $bulkId = new None(),
    ) {}
}
