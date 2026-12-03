<?php

declare(strict_types=1);

namespace App\Providers;

use App\Access\Contracts\PolicyCatalogue;
use App\Access\Contracts\ReadEntitlements;
use App\Access\Dtos\PolicyDefinition;
use App\Access\Dtos\ReadEntitlement;
use App\Actors\Repositories\Support\ActorNameReader;
use App\Agents\Enums\AccessType;
use App\Assignments\AssigneeLocks;
use App\Assignments\AssignmentAdmissionService;
use App\Assignments\AssignmentRegistry;
use App\Assignments\AssignmentRoom;
use App\Assignments\Contracts\AssignedWorkQuery as AssignedWorkResolverContract;
use App\Assignments\Contracts\AssigneeLocks as AssigneeLocksContract;
use App\Assignments\Contracts\AssigneeRepository as AssigneeResolverContract;
use App\Assignments\Contracts\AssignmentProviders;
use App\Assignments\Contracts\AssignmentQuery as AssignmentQueryContract;
use App\Assignments\Contracts\AssignmentRegistration;
use App\Assignments\Contracts\AssignmentRepository as AssignmentResolverContract;
use App\Assignments\Contracts\AssignmentStorage as AssignmentStorageContract;
use App\Assignments\Contracts\AssignmentTransaction as AssignmentTransactionContract;
use App\Assignments\Contracts\AssignmentWriter;
use App\Assignments\Contracts\AutoAssignmentAccess;
use App\Assignments\Contracts\AutoAssignmentRepository as AutoAssignmentRepositoryContract;
use App\Assignments\Contracts\AutoAssignmentWriter;
use App\Assignments\Contracts\CleanupAssignmentWriter;
use App\Assignments\Contracts\ResponsibilityWriter as ResponsibilityWriterContract;
use App\Assignments\DenyAllAutoAssignmentAccess;
use App\Assignments\Policies\AssignmentPolicy;
use App\Assignments\Policies\AssignmentRecipientPolicy;
use App\Assignments\Queries\AssignedWorkQuery;
use App\Assignments\Repositories\AssignmentRepository;
use App\Assignments\Repositories\AutoAssignmentRepository;
use App\Assignments\ResponsibilityWriter;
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
        $this->app->singleton(AssignmentRegistry::class);
        $this->app->bindIf(AutoAssignmentAccess::class, DenyAllAutoAssignmentAccess::class);
        $this->app->bind(AssignmentRegistration::class, AssignmentRegistry::class);
        $this->app->bind(AssignmentProviders::class, AssignmentRegistry::class);
        $this->app->bind(AssignmentTransactionContract::class, AssignmentTransaction::class);
        $this->app->bind(AssignmentStorageContract::class, AssignmentStorage::class);
        $this->app->scoped(AssignmentWriter::class, StoredAssignmentWriter::class);
        $this->app->scoped(CleanupAssignmentWriter::class, StoredAssignmentWriter::class);
        $this->app->scoped(ResponsibilityWriterContract::class, ResponsibilityWriter::class);
        $this->app->scoped(AssigneeLocksContract::class, AssigneeLocks::class);
        $this->app->scoped(AssignmentAdmissionService::class);
        $this->app->scoped(AssignmentResolverContract::class, AssignmentRepository::class);
        $this->app->scoped(AssigneeResolverContract::class, ActorNameReader::class);
        $this->app->scoped(AssignmentQueryContract::class, AssignmentQuery::class);
        $this->app->scoped(AssignedWorkResolverContract::class, AssignedWorkQuery::class);
        $this->app->scoped(AutoAssignmentRepositoryContract::class, AutoAssignmentRepository::class);
        $this->app->alias(AutoAssignmentRepository::class, AutoAssignmentWriter::class);
        $this->app->scoped(AssignmentRoom::class);
        $this->app->scoped(AutoAssignmentRepository::class);
    }

    public function boot(PolicyCatalogue $policies, ReadEntitlements $reads): void
    {
        $readGrant = ReadEntitlement::grant(AssignmentPolicy::class);

        $reads->declare('assignees_list', $readGrant);
        $reads->declare('assignments_read', $readGrant);

        $policies->register('Core', new PolicyDefinition(
            AssignmentPolicy::class,
            [AccessType::Read, AccessType::Create, AccessType::Edit],
        ));

        $policies->register('Core', new PolicyDefinition(
            AssignmentRecipientPolicy::class,
            [AccessType::Create, AccessType::Delegate, AccessType::Delete],
        ));

        $this->loadCoreRoutes('assignments/assignments.php');

        $this->app->booted(function (): void {
            $registry = $this->app->make(AssignmentRegistry::class);
            $registry->checkRecordModels($this->app->make(LinkTypeRegistry::class));
            $registry->checkCandidates();
        });
    }
}
