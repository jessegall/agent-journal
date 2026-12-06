<?php

declare(strict_types=1);

namespace App\Providers;

use App\Access\Contracts\PolicyCatalogue;
use App\Access\Contracts\ReadEntitlementRegistry;
use App\Access\Dtos\PolicyDefinition;
use App\Access\Dtos\ReadEntitlement;
use App\Actors\Repositories\Support\ActorNameReader;
use App\Agents\Enums\AccessType;
use App\Assignments\AssigneeLockService;
use App\Assignments\AssignmentAdmissionService;
use App\Assignments\AssignmentRegistry;
use App\Assignments\Contracts\AssigneeLockService as AssigneeLocksContract;
use App\Assignments\Contracts\AssigneeRepository as AssigneeResolverContract;
use App\Assignments\Contracts\AssignmentProviderRegistry;
use App\Assignments\Contracts\AssignmentQuery as AssignmentQueryContract;
use App\Assignments\Contracts\AssignmentRegistration;
use App\Assignments\Contracts\AssignmentRepository as AssignmentResolverContract;
use App\Assignments\Contracts\AssignmentStorage as AssignmentStorageContract;
use App\Assignments\Contracts\AssignmentTransaction as AssignmentTransactionContract;
use App\Assignments\Contracts\AssignmentWriter;
use App\Assignments\Contracts\CleanupAssignmentWriter;
use App\Assignments\Policies\AssignmentPolicy;
use App\Assignments\Repositories\AssignmentRepository;
use App\Assignments\Storage\AssignmentQuery;
use App\Assignments\Storage\AssignmentStorage;
use App\Assignments\Storage\AssignmentTransaction;
use App\Assignments\StoredAssignmentWriter;
use App\Providers\Concerns\LoadsCoreRoutes;
use App\Records\LinkTypeRegistry;
use Illuminate\Support\ServiceProvider;

/**
 * Keeps one registry of assignable record types and actor types for the worker, and checks once the application has
 * booted that every registered type is a link alias of an Assignable model and every candidates's owner may use its type,
 * so an owner may register its alias, or the type its candidates holds, late.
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

    public function boot(PolicyCatalogue $policies, ReadEntitlementRegistry $reads): void
    {
        $readGrant = ReadEntitlement::grant(AssignmentPolicy::class);

        $reads->declare('assignees_list', $readGrant);
        $reads->declare('assignments_read', $readGrant);

        $policies->register('Core', new PolicyDefinition(
            AssignmentPolicy::class,
            [
                AccessType::Read,
                AccessType::Create,
                AccessType::Edit,
                AccessType::TakeAssignment,
                AccessType::Delegate,
                AccessType::Delete,
            ],
        ));

        $this->loadCoreRoutes('assignments/assignments.php');

        $this->app->booted($this->checkRecordModels(...));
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
        $this->app->bind(AssignmentStorageContract::class, AssignmentStorage::class);
        $this->app->scoped(AssignmentWriter::class, StoredAssignmentWriter::class);
        $this->app->scoped(CleanupAssignmentWriter::class, StoredAssignmentWriter::class);
        $this->app->scoped(AssigneeLocksContract::class, AssigneeLockService::class);
        $this->app->scoped(AssignmentAdmissionService::class);
    }

    private function bindAssignmentReads(): void
    {
        $this->app->scoped(AssignmentResolverContract::class, AssignmentRepository::class);
        $this->app->scoped(AssigneeResolverContract::class, ActorNameReader::class);
        $this->app->scoped(AssignmentQueryContract::class, AssignmentQuery::class);
    }

    private function checkRecordModels(): void
    {
        $registry = $this->app->make(AssignmentRegistry::class);
        $registry->checkRecordModels($this->app->make(LinkTypeRegistry::class));
    }
}
