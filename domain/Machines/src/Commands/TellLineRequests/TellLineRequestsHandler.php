<?php

declare(strict_types=1);

namespace Domain\Machines\Commands\TellLineRequests;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Machines\Models\MachineLineRequest;

/**
 * Raises the change of each waiting press.
 */
#[Handles(TellLineRequestsCommand::class)]
final readonly class TellLineRequestsHandler extends CommandHandler
{
    /**
     * The most presses told at once.
     */
    private const int REQUESTS_LIMIT = 50;

    /**
     * Raises the change of the oldest presses.
     */
    public function handle(): void
    {
        foreach (MachineLineRequest::query()->oldest('id')->limit(self::REQUESTS_LIMIT)->get() as $request) {
            $request->tell();
        }
    }
}
