<?php

declare(strict_types=1);

namespace App\Providers;

use App\Access\Contracts\PolicyCatalogue;
use App\Access\Data\PolicyDefinition;
use App\Actors\Contracts\IdentityLinks as IdentityLinksContract;
use App\Agents\Enums\AccessType;
use App\Providers\Concerns\LoadsCoreRoutes;
use App\Records\Contracts\RecordHolderLabel;
use App\Records\Contracts\RecordLinker as RecordLinkerContract;
use App\Records\Contracts\RecordProviderRegistration;
use App\Records\Contracts\RecordRepository as RecordRepositoryContract;
use App\Records\Contracts\RecordSummaries as RecordSummariesContract;
use App\Records\IdentityLinks;
use App\Records\NoRecordHolderLabel;
use App\Records\Policies\RecordLinkPolicy;
use App\Records\RecordLinker;
use App\Records\RecordSummaries;
use App\Records\Repositories\RecordRepository;
use Illuminate\Support\ServiceProvider;

/**
 * Serves the routes and the link:add and link:remove commands that read and link records of every domain, and the
 * registry of record summaries.
 */
final class RecordsServiceProvider extends ServiceProvider
{
    use LoadsCoreRoutes;

    public function register(): void
    {
        $this->app->bind(RecordLinkerContract::class, RecordLinker::class);
        $this->app->bind(IdentityLinksContract::class, IdentityLinks::class);
        $this->app->bind(RecordProviderRegistration::class, RecordRepository::class);
        $this->app->bind(RecordRepositoryContract::class, RecordRepository::class);
        $this->app->bind(RecordSummariesContract::class, RecordSummaries::class);
        $this->app->bindIf(RecordHolderLabel::class, NoRecordHolderLabel::class);
    }

    public function boot(PolicyCatalogue $policies): void
    {
        $policies->register(
            'Core',
            new PolicyDefinition(RecordLinkPolicy::class, [AccessType::Create, AccessType::Edit]),
        );

        $this->loadCoreRoutes('records/links.php');
    }
}
