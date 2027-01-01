<?php

declare(strict_types=1);

namespace App\Engine\Sharing\Jobs;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RunEvery;
use App\Engine\Records\Models\SharedCopy;
use App\Engine\Sharing\Commands\DropAbandonedReviews\DropAbandonedReviewsCommand;
use Carbon\CarbonImmutable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Filesystem\Factory;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue;

/**
 * Drops abandoned reviews, and removes the folders of shared pages no copy names.
 */
#[RunEvery(1)]
#[Queue('long'), Connection('long')]
final class SweepSharedCopies implements ShouldQueue
{
    use Queueable;

    /**
     * How long, in seconds, a folder is left alone, as its file is written before its copy is kept.
     */
    private const int YOUNG_SECONDS = 600;

    private const int ROUND_LIMIT = 500;

    /**
     * Sweeps the reviews and the folders.
     */
    public function handle(CommandBus $commands, Factory $disks): void
    {
        $commands->dispatch(new DropAbandonedReviewsCommand());

        $disk = $disks->disk(SharedCopy::DISK);
        $old = array_filter($disk->directories(), $this->isOld($disk, ?));

        foreach (array_chunk($old, self::ROUND_LIMIT) as $folders) {
            $named = SharedCopy::query()->whereKey($folders)->limit(self::ROUND_LIMIT)->textsOf('id');

            array_map($disk->deleteDirectory(...), array_values(array_diff($folders, $named)));
        }
    }

    /**
     * Whether nothing was written in the folder lately.
     */
    private function isOld(Filesystem $disk, string $folder): bool
    {
        return $disk->lastModified($folder) < CarbonImmutable::now()->subSeconds(self::YOUNG_SECONDS)->getTimestamp();
    }
}
