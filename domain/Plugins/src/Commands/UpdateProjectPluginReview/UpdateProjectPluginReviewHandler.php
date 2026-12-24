<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\UpdateProjectPluginReview;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Plugins\Jobs\PluginReviewSweeper;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Plugins\Support\OwnerOnly;
use Domain\Plugins\Support\ReviewAccountReader;
use Generator;

/**
 * Keeps what an owner of the journal approves for the reviews, and ends those that go on without it.
 */
#[Handles(UpdateProjectPluginReviewCommand::class)]
final readonly class UpdateProjectPluginReviewHandler extends CommandHandler
{
    public function __construct(private ReviewAccountReader $accounts) {}

    /**
     * Sets what the reviews may use.
     *
     * @param  UpdateProjectPluginReviewCommand  $command
     * @param  Plugin  $plugin
     * @param  ProjectPlugin  $projectPlugin
     * @param  Actor  $actor
     * @return Generator<int, PluginReviewSweeper, mixed, ProjectPlugin>
     */
    public function handle(
        UpdateProjectPluginReviewCommand $command,
        Plugin $plugin,
        ProjectPlugin $projectPlugin,
        Actor $actor,
    ): Generator {
        OwnerOnly::assert($actor);

        if ($command->data->isAllowed) {
            $projectPlugin->allowReviews($this->accounts->consentOf($command->data, $actor));

            return $projectPlugin;
        }

        $projectPlugin->refuseReviews($command->data->seenRevision);

        yield new PluginReviewSweeper();

        return $projectPlugin;
    }
}
