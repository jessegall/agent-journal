<?php

declare(strict_types=1);

namespace App\Deprecated\Providers;

use App\Deprecated\Bus\Contracts\PipelineRunner as PipelineRunnerContract;
use App\Deprecated\Bus\Pipelines\Support\PipelineRunner;
use App\Messages\MessageSearch;
use App\Deprecated\Processes\Contracts\StatementDeadlineRunner as StatementDeadlinesContract;
use App\Deprecated\Search\Contracts\MessageSearch as MessageSearchContract;
use App\Deprecated\Search\Contracts\RecordSearch as RecordSearchContract;
use App\Deprecated\Search\Contracts\SearchSourceCatalogue as SearchSourceCatalogueContract;
use App\Deprecated\Search\Contracts\TieredSearch as TieredSearchContract;
use App\Deprecated\Search\RecordSearch;
use App\Deprecated\Search\SearchSourceCatalogue;
use App\Deprecated\Search\StatementDeadlineRunner;
use App\Deprecated\Search\TieredSearch;
use App\Deprecated\Support\ProjectCode;
use Illuminate\Support\ServiceProvider;

/**
 * Loads the core that every domain and module builds on: the migrations and listeners of its agents, hooks and links.
 * The core names no domain; domains and modules plug into it.
 *
 * @deprecated
 */
final class CoreServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PipelineRunnerContract::class, PipelineRunner::class);
        $this->app->bind(TieredSearchContract::class, TieredSearch::class);
        $this->app->bind(RecordSearchContract::class, RecordSearch::class);
        $this->app->bind(SearchSourceCatalogueContract::class, SearchSourceCatalogue::class);
        $this->app->bind(StatementDeadlinesContract::class, StatementDeadlineRunner::class);
        $this->app->bind(MessageSearchContract::class, MessageSearch::class);
    }

    public function boot(): void
    {
        // Core's Artisan commands, app/Console/Commands, for the console and for the journal routes that list them.
        $this->commands(ProjectCode::consoleCommandsBeside(__DIR__));
    }
}
