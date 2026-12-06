<?php

declare(strict_types=1);

namespace App\Providers;

use App\Access\Contracts\PolicyCatalogue;
use App\Access\Contracts\ReadEntitlementRegistry;
use App\Access\Contracts\SystemEntryPolicyRegistry;
use App\Access\Dtos\PolicyDefinition;
use App\Access\Dtos\ReadEntitlement;
use App\Actors\ActorDestinationProvider;
use App\Actors\ActorInboxQuery;
use App\Actors\Contracts\ActorInboxQuery as ActorInboxResolverContract;
use App\Actors\Contracts\ActorTypeRegistry;
use App\Actors\Contracts\DefaultInboxProvisioner as DefaultInboxProvisionerContract;
use App\Actors\DefaultInboxProvisioner;
use App\Agents\AgentNoticeSender;
use App\Agents\Contracts\AgentNoticeSender as AgentNoticesContract;
use App\Agents\Enums\AccessType;
use App\Assignments\AssigneeDefinition;
use App\Assignments\Contracts\AssignmentDestinationQuery as AssignmentDestinationResolverContract;
use App\Assignments\Contracts\AssignmentRegistration;
use App\Assignments\Contracts\SharedHolderQuery as SharedHoldersContract;
use App\Assignments\DestinationRegistry;
use App\Assignments\Queries\AssignmentDestinationQuery;
use App\Console\Commands\InstallInboxesCommand;
use App\Inboxes\Contracts\InboxMemberPolicyRegistry as InboxMemberPolicyRegistryContract;
use App\Inboxes\Contracts\InboxMemberRouteRegistry;
use App\Inboxes\Contracts\InboxRepository as InboxRepositoryContract;
use App\Inboxes\InboxAssigneeProvider;
use App\Inboxes\InboxDestinationProvider;
use App\Inboxes\Models\Inbox;
use App\Inboxes\Repositories\InboxRepository;
use App\Inboxes\SharedHolderQuery;
use App\Messages\Contracts\MessageParticipantSource as MessageParticipantsContract;
use App\Messages\Contracts\MessageReaderPolicy as MessageReaderPolicyContract;
use App\Messages\Message\MessageParticipantSource;
use App\Messages\MessageChangeReader;
use App\Messages\MessageReaderPolicy;
use App\Messages\Models\Message;
use App\Messages\Policies\MessagePolicy;
use App\Messages\ReaderWorkProfile;
use App\Notifications\Contracts\NotificationDelivery as NotificationDeliveryContract;
use App\Notifications\Contracts\NotificationService as NotificationServiceContract;
use App\Notifications\Contracts\NotificationTargetRegistry as NotificationTargetRegistryContract;
use App\Notifications\NotificationChangeRetention;
use App\Notifications\NotificationDelivery;
use App\Notifications\NotificationReceiptService;
use App\Notifications\NotificationService;
use App\Notifications\NotificationTargetRegistry;
use App\Providers\Concerns\LoadsCoreRoutes;
use App\Records\Contracts\ChangeFeed;
use App\Records\Contracts\RecordProviderRegistration;
use App\Records\MessageLinkSource;
use App\States\Data\ReplyBudget;
use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\ServiceProvider;

/**
 * Core's messaging between actors: messages, their reads and the inboxes they are sent into.
 */
final class CommunicationServiceProvider extends ServiceProvider
{
    use LoadsCoreRoutes;

    public function register(): void
    {
        $this->app->bind(AgentNoticesContract::class, AgentNoticeSender::class);
        $this->app->bind(NotificationDeliveryContract::class, NotificationDelivery::class);
        $this->bindInboxAccess();
        $this->bindDestinationsAndNotifications();

        $this->app->singleton(ReplyBudget::class, fn () => new ReplyBudget(
            $this->app->make('config')->integer('journal.hooks.answer_budget'),
        ));
    }

    public function boot(
        RecordProviderRegistration $records,
        PolicyCatalogue $policies,
        ReadEntitlementRegistry $reads,
        DestinationRegistry $destinations,
        AssignmentRegistration $assignments,
        NotificationTargetRegistry $notificationTargets,
        InboxMemberPolicyRegistryContract $inboxMembers,
        InboxMemberRouteRegistry $memberRoutes,
        ActorTypeRegistry $actorTypes,
        SystemEntryPolicyRegistry $systemEntries,
        ChangeFeed $changes,
    ): void {
        $this->registerInboxEntry($systemEntries, $inboxMembers, $memberRoutes, $changes);
        $this->declareMessageReads($reads);

        $this->registerMessagePolicies($policies);

        $this->commands([InstallInboxesCommand::class]);
        $this->registerDestinations($destinations, $actorTypes);

        $assignments->registerAssignees(new AssigneeDefinition(Inbox::ASSIGNEE_TYPE, InboxAssigneeProvider::class));

        $this->callAfterResolving(Schedule::class, $this->scheduleNotificationMaintenance(...));

        $this->registerInboxRoutesAndRecords($records);
    }

    private function scheduleNotificationMaintenance(Schedule $schedule): void
    {
        $schedule->call(fn (NotificationReceiptService $receipts) => $receipts->queuePendingMarkAll())->everyMinute();
        $schedule->call(fn (NotificationChangeRetention $pruning) => $pruning->prune(CarbonImmutable::now()))->hourly();
    }

    private function bindInboxAccess(): void
    {
        $this->app->scoped(MessageParticipantSource::class);
        $this->app->bind(MessageParticipantsContract::class, MessageParticipantSource::class);
        $this->app->scoped(DefaultInboxProvisionerContract::class, DefaultInboxProvisioner::class);
        $this->app->scoped(ActorInboxResolverContract::class, ActorInboxQuery::class);
        $this->app->scoped(InboxRepositoryContract::class, InboxRepository::class);
        $this->app->bind(MessageReaderPolicyContract::class, MessageReaderPolicy::class);
        $this->app->scoped(ReaderWorkProfile::class);
        $this->app->scoped(SharedHoldersContract::class, SharedHolderQuery::class);
    }

    private function bindDestinationsAndNotifications(): void
    {
        $this->app->singleton(DestinationRegistry::class);
        $this->app->scoped(AssignmentDestinationResolverContract::class, AssignmentDestinationQuery::class);
        $this->app->singleton(NotificationTargetRegistry::class);
        $this->app->singleton(NotificationTargetRegistryContract::class, NotificationTargetRegistry::class);
        $this->app->bind(NotificationServiceContract::class, NotificationService::class);
    }

    private function registerInboxEntry(
        SystemEntryPolicyRegistry $entries,
        InboxMemberPolicyRegistryContract $members,
        InboxMemberRouteRegistry $routes,
        ChangeFeed $changes,
    ): void {
        $routes->open('communication.');
        $changes->register(MessageChangeReader::class);
        $members->allowAccesses(MessagePolicy::class, MessagePolicy::MEMBER_ACCESSES);
        $entries->allowAccesses('driver switch', MessagePolicy::class, MessagePolicy::MEMBER_ACCESSES);
        $entries->allowAccesses('child stopped', MessagePolicy::class, MessagePolicy::MEMBER_ACCESSES);
    }

    private function declareMessageReads(ReadEntitlementRegistry $reads): void
    {
        $readGrant = ReadEntitlement::grant(MessagePolicy::class);

        $reads->declare('messages_read', $readGrant);
        $reads->declare('messages_read_unread', $readGrant);
        $reads->declare('questions_read', $readGrant);
        $reads->declare('inbox_history', $readGrant);
        $reads->declare('attachments_read', $readGrant);
    }

    private function registerMessagePolicies(PolicyCatalogue $policies): void
    {
        $policies->register('Core', new PolicyDefinition(
            MessagePolicy::class,
            [...MessagePolicy::MEMBER_ACCESSES, AccessType::ReadAllMessages, AccessType::AdministerMessages],
        ));

    }

    private function registerDestinations(DestinationRegistry $destinations, ActorTypeRegistry $actorTypes): void
    {
        $destinations->register(Inbox::ASSIGNEE_TYPE, InboxDestinationProvider::class);

        $this->app->booted(function () use ($destinations, $actorTypes): void {
            foreach ($actorTypes->types() as $actorType) {
                $destinations->register($actorType, ActorDestinationProvider::class);
            }
        });
    }

    private function registerInboxRoutesAndRecords(RecordProviderRegistration $records): void
    {
        $this->loadCoreRoutes('communication/communication.php');
        $records->register(Message::linkType(), MessageLinkSource::class);
    }
}
