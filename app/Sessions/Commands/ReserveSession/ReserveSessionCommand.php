<?php

declare(strict_types=1);

namespace App\Sessions\Commands\ReserveSession;

use App\Support\Data\RecordIdentity;
use App\Sessions\Dtos\SessionOptions;
use App\Sessions\SessionCommand;

/**
 * Makes a session of the agent on the driver and account with its policy frozen and no stack yet, and gives its id;
 * only the opening of a session runs it.
 *
 * @extends SessionCommand<RecordIdentity>
 */
final readonly class ReserveSessionCommand extends SessionCommand
{
    public function __construct(
        public string $agentId,
        public SessionOptions $options,
    ) {}
}
