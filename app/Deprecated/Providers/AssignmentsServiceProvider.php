<?php

declare(strict_types=1);

namespace App\Deprecated\Providers;

use App\Deprecated\Actors\Support\ActorNameReader;
use App\Deprecated\Assignments\AssignmentRegistry;
use App\Deprecated\Assignments\AssignmentSource;
use App\Deprecated\Assignments\Contracts\AssignedIdSource as AssignedIdSourceContract;
use App\Deprecated\Assignments\Contracts\AssigneeSource as AssigneeResolverContract;
use App\Deprecated\Assignments\Contracts\AssignmentProviderRegistry;
use App\Deprecated\Assignments\Contracts\AssignmentRegistration;
use App\Deprecated\Assignments\Contracts\AssignmentSource as AssignmentSourceContract;
use App\Deprecated\Assignments\Contracts\AssignmentTransaction as AssignmentTransactionContract;
use App\Deprecated\Assignments\Storage\AssignedIdSource;
use App\Deprecated\Assignments\Storage\AssignmentTransaction;
use App\Deprecated\Providers\Concerns\LoadsCoreRoutes;
use App\Deprecated\Records\LinkTypeRegistry;
use Illuminate\Support\ServiceProvider;

/**
 * Keeps one registry of assignable record types and actor types for the worker, and checks once the application has
 * booted that every registered type is a link alias of an Assignable model and every candidates's owner may use its type,
 * so an owner may register its alias, or the type its candidates holds, late.
 *
 * @deprecated
 */
final class AssignmentsServiceProvider extends ServiceProvider
{
    use LoadsCoreRoutes;

    public function register(): void
    {
        $this->bindRegistration();
        $this->bindAssignmentWrites();
        $this->bindAssignmentReads();
    }

    public function boot(): void
    {
        $this->loadCoreRoutes('assignments/assignments.php');

        $this->app->booted($this->validateRecordModels(...));
    }

    private function bindRegistration(): void
    {
        $this->app->singleton(AssignmentRegistry::class);
        $this->app->bind(AssignmentRegistration::class, AssignmentRegistry::class);
        $this->app->bind(AssignmentProviderRegistry::class, AssignmentRegistry::class);
    }

    private function bindAssignmentWrites(): void
    {
        $this->app->bind(AssignmentTransactionContract::class, AssignmentTransaction::class);
    }

    private function bindAssignmentReads(): void
    {
        $this->app->scoped(AssignmentSourceContract::class, AssignmentSource::class);
        $this->app->scoped(AssigneeResolverContract::class, ActorNameReader::class);
        $this->app->scoped(AssignedIdSourceContract::class, AssignedIdSource::class);
    }

    private function validateRecordModels(): void
    {
        $registry = $this->app->make(AssignmentRegistry::class);
        $registry->validateRecordModels($this->app->make(LinkTypeRegistry::class));
    }
}
