<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\OpenProcessCard;

use App\Deprecated\States\Data\FactAddress;
use App\Deprecated\Support\Data\RecordIdentity;
use Domain\Chat\ChatCommand;

/**
 * Makes the chat card of a process run when the run is admitted, hidden until it is presented. Only the listener of
 * admitted runs runs it.
 *
 * @extends ChatCommand<RecordIdentity>
 *
 * @deprecated
 */
final readonly class OpenProcessCardCommand extends ChatCommand
{
    public function __construct(public string $runId, public FactAddress $address) {}
}
