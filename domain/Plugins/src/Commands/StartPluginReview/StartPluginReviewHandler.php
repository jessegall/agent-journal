<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\StartPluginReview;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Models\PluginReview;
use Domain\Plugins\Support\ReviewStarter;

/**
 * Starts the agent of the review in a chat about the check.
 */
#[Handles(StartPluginReviewCommand::class)]
final readonly class StartPluginReviewHandler extends CommandHandler
{
    public function __construct(private ReviewStarter $starter) {}

    /**
     * Has a new agent review the check, and keeps the review.
     */
    public function handle(
        StartPluginReviewCommand $command,
        Plugin $plugin,
        PluginCheckRun $run,
        Actor $actor,
    ): PluginReview {
        $started = $this->starter->start($run->asResource(), $actor, $run->reviewConsent());

        return PluginReview::createFor($run, $started);
    }
}
