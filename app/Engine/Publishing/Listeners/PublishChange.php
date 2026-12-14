<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Listeners;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Publishing\Commands\PublishAgentFiles\PublishAgentFilesCommand;
use App\Engine\Publishing\Enums\PublicationMode;
use App\Engine\Publishing\PublishedFileReader;
use App\Engine\Settings\Settings;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Publishes the changed files to every agent that has a version in use, while Publish changes by themselves is on.
 */
final readonly class PublishChange implements ShouldQueue
{
    public const string AUTOMATIC = 'publishing.automatic';

    public function __construct(
        private Settings $settings,
        private PublishedFileReader $published,
        private CommandBus $commands,
    ) {}

    /**
     * Publishes to the agents once a change of what they get happened; nothing while the switch is off.
     */
    public function handle(BusMessage $event): void
    {
        $actorIds = $this->published->actorIdsWithVersionInUse();
        $isPublished = $this->settings->switchOf(self::AUTOMATIC) && $actorIds !== [];

        if ($isPublished) {
            $this->commands->dispatch(new PublishAgentFilesCommand($actorIds, PublicationMode::Automatically));
        }
    }
}
