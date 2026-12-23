<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\RequestProcessReview;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\ProcessActivityReader;
use App\Engine\Shell\ProcessSupervisor;

#[Handles(RequestProcessReviewCommand::class)]
final readonly class RequestProcessReviewHandler extends CommandHandler
{
    public function __construct(private ProcessActivityReader $activities, private Settings $settings) {}

    /**
     * Requests the review from the agent, with what the process does now.
     */
    public function handle(Process $process): void
    {
        $activity = $this->activities->activityOf($process);
        $stopsAfter = $this->settings->numberOf(ProcessSupervisor::STOP_AFTER_MINUTES);

        $process->requestReview($activity, $stopsAfter);
    }
}
