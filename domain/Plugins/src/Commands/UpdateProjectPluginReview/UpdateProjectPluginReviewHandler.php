<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\UpdateProjectPluginReview;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Some;
use Domain\Plugins\Jobs\EndEachFinishedReview;
use Domain\Plugins\Models\ProjectPlugin;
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
     * @param  ProjectPlugin  $projectPlugin
     * @param  Actor  $actor
     * @return Generator<int, EndEachFinishedReview, mixed, ProjectPlugin>
     */
    public function handle(
        UpdateProjectPluginReviewCommand $command,
        ProjectPlugin $projectPlugin,
        Actor $actor,
    ): Generator {
        if ($command->data->isAllowed) {
            $projectPlugin->allowReviews($this->accounts->consentOf($command->data, $actor));

            return $projectPlugin;
        }

        $projectPlugin->refuseReviews($actor, $command->data->seenRevision);

        yield new EndEachFinishedReview(new Some($command->pluginId), new Some($projectPlugin->project_id));

        return $projectPlugin;
    }
}
