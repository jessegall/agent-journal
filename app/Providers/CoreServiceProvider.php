<?php

declare(strict_types=1);

namespace App\Providers;

use App\Bus\Contracts\PipelineRunner as PipelineRunnerContract;
use App\Bus\Pipelines\Support\PipelineRunner;
use App\Messages\MessageSearch;
use App\Processes\Contracts\StatementDeadlineRunner as StatementDeadlinesContract;
use App\Search\Contracts\MessageSearch as MessageSearchContract;
use App\Search\Contracts\RecordSearch as RecordSearchContract;
use App\Search\Contracts\SearchSourceCatalogue as SearchSourceCatalogueContract;
use App\Search\Contracts\TieredSearch as TieredSearchContract;
use App\Search\RecordSearch;
use App\Search\SearchSourceCatalogue;
use App\Search\StatementDeadlineRunner;
use App\Search\TieredSearch;
use App\Support\ProjectCode;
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
