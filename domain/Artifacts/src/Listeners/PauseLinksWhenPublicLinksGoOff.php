<?php

declare(strict_types=1);

namespace Domain\Artifacts\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Settings\Events\SettingUpdated;
use App\Engine\Sharing\PublicLinks;
use Domain\Artifacts\Commands\PauseArtifactLinks\PauseArtifactLinksCommand;

/**
 * Refuses every link to an artifact as soon as public links are switched off.
 */
final readonly class PauseLinksWhenPublicLinksGoOff
{
    public function __construct(private PublicLinks $links, private CommandBus $commands) {}

    public function handle(SettingUpdated $event): void
    {
        if ($event->key === PublicLinks::ON_SETTING && ! $this->links->areOn()) {
            $this->commands->dispatch(new PauseArtifactLinksCommand());
        }
    }
}
