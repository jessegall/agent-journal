<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\ReuseRunToken;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Sessions\Models\DriverRun;

/**
 * Has a run answer to the token of an earlier one too, as it goes on in the driver that one started.
 *
 * @extends Command<null>
 */
#[InternalCommand]
final readonly class ReuseRunTokenCommand extends Command
{
    /**
     * @param  string  $runId
     * @param  string  $tokenHash  of the token the driver was started with
     */
    public function __construct(
        #[Target(DriverRun::class)]
        public string $runId,
        public string $tokenHash,
    ) {}
}
