<?php

declare(strict_types=1);

namespace App\Deprecated\Providers;

use App\Deprecated\Http\Contracts\RecordHolderLabel;
use App\Deprecated\Http\NoRecordHolderLabel;
use App\Deprecated\Providers\Concerns\LoadsCoreRoutes;
use App\Deprecated\Records\ChangeFeed;
use App\Deprecated\Records\Contracts\ChangeFeed as ChangeFeedContract;
use App\Deprecated\Records\Contracts\RecordProviderRegistration;
use App\Deprecated\Records\Contracts\RecordRegistry as RecordRegistryContract;
use App\Deprecated\Records\Contracts\RecordSummaryRegistry as RecordSummaryRegistryContract;
use App\Deprecated\Records\RecordSummaryRegistry;
use App\Deprecated\Records\Support\RecordRegistry;
use Illuminate\Support\ServiceProvider;

/**
 * Serves the routes and the link:add and link:remove commands that read and link records of every domain, and the
 * registry of record summaries.
 *
 * @deprecated
 */
final class RecordsServiceProvider extends ServiceProvider
{
    use LoadsCoreRoutes;

    public function register(): void
    {
        $this->app->bind(RecordProviderRegistration::class, RecordRegistry::class);
        $this->app->bind(RecordRegistryContract::class, RecordRegistry::class);
        $this->app->bind(RecordSummaryRegistryContract::class, RecordSummaryRegistry::class);
        // The feed keeps only the classes registered at boot; each source is built per call.
        $this->app->singleton(ChangeFeedContract::class, ChangeFeed::class);
        $this->app->bindIf(RecordHolderLabel::class, NoRecordHolderLabel::class);
    }

    public function boot(): void
    {
        $this->loadCoreRoutes('records/links.php');
    }
}
