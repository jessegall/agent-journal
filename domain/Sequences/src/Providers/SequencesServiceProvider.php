<?php

declare(strict_types=1);

namespace Domain\Sequences\Providers;

use App\Records\Contracts\RecordSummaries;
use Domain\Sequences\Models\SequenceRun;
use Domain\Sequences\Support\SequenceRunSummaryProvider;
use Illuminate\Support\ServiceProvider;

/**
 * Registers a sequence run's summary, as the chat lines that show a run read it.
 */
final class SequencesServiceProvider extends ServiceProvider
{
    public function boot(RecordSummaries $summaries): void
    {
        $this->loadRoutesFrom(dirname(__DIR__, 2).'/routes/pages.php');

        $summaries->register(SequenceRun::linkType(), SequenceRunSummaryProvider::class);
    }
}
