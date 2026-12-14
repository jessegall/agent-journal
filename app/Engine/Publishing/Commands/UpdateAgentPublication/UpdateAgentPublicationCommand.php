<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Commands\UpdateAgentPublication;

use App\Engine\Bus\Command;
use App\Engine\Publishing\Data\UpdateAgentPublicationData;

/**
 * Records why the delivery of an agent's files failed; a delivery that is no longer the newest asked for is left out.
 */
final readonly class UpdateAgentPublicationCommand extends Command
{
    public function __construct(
        public string $actorId,
        public UpdateAgentPublicationData $data,
    ) {}
}
