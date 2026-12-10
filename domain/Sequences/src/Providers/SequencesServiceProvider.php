<?php

declare(strict_types=1);

namespace Domain\Sequences\Providers;

use App\Deprecated\Domains\ScriptClassRegistry;
use App\Deprecated\Records\Contracts\RecordSummaryRegistry as RecordSummaryRegistryContract;
use Domain\Sequences\Events\SequenceStarted;
use Domain\Sequences\Events\SequenceStepReached;
use Domain\Sequences\Http\Pages\Sequences\Resolvers\NamedSequenceDataResolver;
use Domain\Sequences\Http\Pages\Sequences\Runs\Resolvers\SequenceRunDataResolver;
use Domain\Sequences\Models\SequenceRun;
use Domain\Sequences\Support\SequenceRunSummaryProvider;
use Illuminate\Support\ServiceProvider;

/**
 * Registers a sequence run's summary, as the chat lines that show a run read it, and reads the run the Runs page asks
 * for once per request.
 *
 * @deprecated
 */
final class SequencesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(SequenceRunDataResolver::class);
        $this->app->scoped(NamedSequenceDataResolver::class);
    }

    public function boot(ScriptClassRegistry $scriptClasses, RecordSummaryRegistryContract $summaries): void
    {
        $scriptClasses->register(
            SequenceStarted::class,
            SequenceStepReached::class,
        );

        $this->loadRoutesFrom(dirname(__DIR__, 2).'/routes/pages.php');

        $summaries->register(SequenceRun::linkType(), SequenceRunSummaryProvider::class);
    }
}
