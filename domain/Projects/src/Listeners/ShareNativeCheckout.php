<?php

declare(strict_types=1);

namespace Domain\Projects\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\Core\Agents\Enums\NativeStatus;
use Domain\Core\Agents\Events\NativeOccurrenceChanged;
use Domain\Projects\Commands\ShareNativeCheckout\ShareNativeCheckoutCommand;

/**
 * Gives a native child that started a share of the checkout its host's run mounted.
 */
final readonly class ShareNativeCheckout
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Dispatches the share for a child that is running.
     */
    public function handle(NativeOccurrenceChanged $changed): void
    {
        if ($changed->status->is(NativeStatus::Running)) {
            $command = new ShareNativeCheckoutCommand($changed->runId, $changed->actorId, $changed->occurrence);

            $this->commands->dispatch($command);
        }
    }
}
