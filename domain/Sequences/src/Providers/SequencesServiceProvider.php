<?php

declare(strict_types=1);

namespace Domain\Sequences\Providers;

use App\Records\Contracts\RecordSummaryRegistry as RecordSummaryRegistryContract;
use Domain\Sequences\Models\SequenceRun;
use Domain\Sequences\Resolvers\AskedSequenceRunResolver;
use Domain\Sequences\Resolvers\NamedSequenceResolver;
use Domain\Sequences\Support\SequenceRunSummaryProvider;
use Illuminate\Support\ServiceProvider;

/**
 * Registers a sequence run's summary, as the chat lines that show a run read it, and reads the run the Runs page asks
 * for once per request.
 */
final class SequencesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(AskedSequenceRunResolver::class);
        $this->app->scoped(NamedSequenceResolver::class);
    }

    public function boot(RecordSummaryRegistryContract $summaries): void
    {
        $this->loadRoutesFrom(dirname(__DIR__, 2).'/routes/pages.php');

        $summaries->register(SequenceRun::linkType(), SequenceRunSummaryProvider::class);
    }
}
