<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Jobs;

use App\Deprecated\Bus\Contracts\JournalCommandDispatcher;
use App\Deprecated\Shell\Commands\ApproveProvenReader\ApproveProvenReaderCommand;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Once a reader's proof is saved, the journal approves the proven reader as itself.
 *
 * @deprecated
 */
final class ApproveProvenReader implements ShouldQueueAfterCommit
{
    use Queueable;

    public function __construct(public readonly ApproveProvenReaderCommand $approval) {}

    public function handle(JournalCommandDispatcher $journal): void
    {
        $journal->run(ApproveProvenReaderCommand::APPROVAL_ENTRY, $this->approval);
    }
}
