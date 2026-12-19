<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Jobs;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Publishing\Commands\PublishAgentFiles\PublishAgentFilesCommand;
use App\Engine\Publishing\Contracts\PublishedFileReader;
use App\Engine\Publishing\Enums\PublicationMode;
use App\Engine\Settings\Contracts\Settings;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Publishes the changed files to every agent that has a version in use, while Publish changes by themselves is on.
 */
final class PublishAgentFilesAutomatically implements ShouldQueue
{
    /**
     * The automatic.
     */
    public const string AUTOMATIC = 'publishing.automatic';

    /**
     * Publishes to the agents once a change of what they get happened; nothing while the switch is off or no domain
     * offers it.
     */
    public function handle(Settings $settings, PublishedFileReader $published, CommandBus $commands): void
    {
        $actorIds = $published->actorIdsWithVersionInUse();
        $isPublished = $settings->isOn(self::AUTOMATIC) && $actorIds !== [];

        if ($isPublished) {
            $commands->dispatch(new PublishAgentFilesCommand($actorIds, PublicationMode::Automatically));
        }
    }
}
