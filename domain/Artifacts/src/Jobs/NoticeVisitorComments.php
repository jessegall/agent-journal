<?php

declare(strict_types=1);

namespace Domain\Artifacts\Jobs;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RunEvery;
use Domain\Artifacts\Commands\MarkVisitorCommentsNoticed\MarkVisitorCommentsNoticedCommand;
use Domain\Artifacts\Models\ArtifactVisitorComment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Marks the comments of visitors nobody was told of, artifact by artifact, which says they came.
 */
#[RunEvery(1)]
final class NoticeVisitorComments implements ShouldQueue
{
    use Queueable;

    private const int ROUND_LIMIT = 500;

    /**
     * Looks at a bounded number of the comments nobody was told of.
     */
    public function handle(CommandBus $commands): void
    {
        $artifactIds = ArtifactVisitorComment::query()->unnoticed()->limit(self::ROUND_LIMIT)->pluck('artifact_id')
            ->unique()->values()->all();

        foreach ($artifactIds as $artifactId) {
            $commands->dispatch(new MarkVisitorCommentsNoticedCommand($artifactId));
        }
    }
}
