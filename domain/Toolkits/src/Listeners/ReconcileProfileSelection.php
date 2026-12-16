<?php

declare(strict_types=1);

namespace Domain\Toolkits\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\Profiles\Events\ProfileEvent;
use Domain\Toolkits\Commands\ReconcileToolkitSelection\ReconcileToolkitSelectionCommand;
use Domain\Toolkits\Images\BuildTargetResolver;
use PhpOption\None;

/**
 * Reconciles a profile's kits after anything happened to the profile, when the profile is gone or runs on another
 * driver than its kits were built for; an edit of its brief alone changes nothing.
 */
final readonly class ReconcileProfileSelection
{
    public function __construct(
        private CommandBus $commands,
        private BuildTargetResolver $targets,
    ) {}

    /**
     * Dispatches the reconcile when the profile's selection needs one.
     */
    public function handle(ProfileEvent $event): void
    {
        if ($this->targets->needsReconcile($event->profileId)) {
            $this->commands->dispatch(new ReconcileToolkitSelectionCommand($event->profileId, None::create()));
        }
    }
}
