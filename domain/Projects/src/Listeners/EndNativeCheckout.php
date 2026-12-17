<?php

declare(strict_types=1);

namespace Domain\Projects\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\Core\Agents\Enums\NativeStatus;
use Domain\Core\Agents\Events\NativeOccurrenceChanged;
use Domain\Projects\Commands\EndNativeCheckout\EndNativeCheckoutCommand;

/**
 * Ends a native child's share of its host's checkout once that run of the child finished or was interrupted.
 */
final readonly class EndNativeCheckout
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Dispatches the end of the share for a child that is no longer running.
     */
    public function handle(NativeOccurrenceChanged $changed): void
    {
        if ($changed->status->isNot(NativeStatus::Running)) {
            $this->commands->dispatch(new EndNativeCheckoutCommand($changed->actorId, $changed->occurrence));
        }
    }
}
