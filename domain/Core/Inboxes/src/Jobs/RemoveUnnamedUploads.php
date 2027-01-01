<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Jobs;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RunEvery;
use Carbon\CarbonImmutable;
use Domain\Core\Inboxes\Commands\DeleteUpload\DeleteUploadCommand;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Upload;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue;

/**
 * Removes the files an agent sent that no message or question named within a day.
 */
#[RunEvery(30)]
#[Queue('long'), Connection('long')]
final class RemoveUnnamedUploads implements ShouldQueue
{
    use Queueable;

    private const int ROUND_LIMIT = 200;

    /**
     * Deletes the files whose day is over.
     */
    public function handle(CommandBus $commands): void
    {
        $due = Upload::queryUnder(Inbox::query())->expired(CarbonImmutable::now());
        $uploads = $due->limit(self::ROUND_LIMIT)->get(['id', 'inbox_id']);

        foreach ($uploads as $upload) {
            $commands->dispatch(new DeleteUploadCommand($upload->inbox_id, $upload->id));
        }
    }
}
