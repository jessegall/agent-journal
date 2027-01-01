<?php

declare(strict_types=1);

namespace Domain\Artifacts\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RunEvery;
use Domain\Artifacts\Commands\SearchForInteractions\SearchForInteractionsCommand;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactVersion;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue;

/**
 * Has the versions searched for anything to play that never were, the newest first and a few each round.
 */
#[RunEvery(1)]
#[Queue('long'), Connection('long')]
final class ResumeInteractionSearches implements BusMessage, ShouldQueue
{
    use Queueable;

    private const int ROUND_LIMIT = 50;

    public function handle(CommandBus $commands): void
    {
        // Ordered as the index is, so the database reads the unsearched ones from it.
        $ids = ArtifactVersion::queryUnder(Artifact::query())->unsearched()->orderByDesc('is_interactive')
            ->orderByDesc('id')->limit(self::ROUND_LIMIT)->pluck('id');

        foreach ($ids as $id) {
            $commands->dispatch(new SearchForInteractionsCommand($id));
        }
    }
}
