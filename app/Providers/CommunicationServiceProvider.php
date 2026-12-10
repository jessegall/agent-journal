<?php

declare(strict_types=1);

namespace App\Providers;

use App\Access\Commands\CreateFirstAccount\CreateFirstAccountCommand;
use App\Access\Commands\RegisterUser\RegisterUserCommand;
use App\Access\Commands\RestoreFactoryResetOwner\RestoreFactoryResetOwnerCommand;
use App\Access\Contracts\GrantRegistry;
use App\Access\Contracts\PolicyCatalogue;
use App\Access\Contracts\ReadEntitlementRegistry;
use App\Access\Dtos\PolicyDefinition;
use App\Access\Dtos\ReadEntitlement;
use App\Actors\ActorDestinationProvider;
use App\Actors\Contracts\ActorTypeRegistry;
use App\Agents\Enums\AccessType;
use App\Assignments\AssigneeDefinition;
use App\Assignments\Contracts\AssignmentRegistration;
use App\Assignments\Contracts\SharedHolderQuery as SharedHoldersContract;
use App\Assignments\DestinationRegistry;
use App\Bus\Contracts\JournalCommandDispatcher;
use App\Console\Commands\InstallInboxesCommand;
use App\Inboxes\Contracts\InboxMemberRouteRegistry;
use App\Inboxes\InboxAssigneeProvider;
use App\Inboxes\InboxDestinationProvider;
use App\Inboxes\InboxSharedHolderSource;
use App\Inboxes\Models\Inbox;
use App\Inboxes\Policies\InboxPolicy;
use App\Messages\Policies\MessagePolicy;
use App\Messages\Contracts\MessageParticipantSource as MessageParticipantSourceContract;
use App\Messages\Message\MessageParticipantSource;
use App\Messages\MessageChangeSource;
use App\Messages\Models\Message;
use App\Notifications\Commands\ResumeMarkingNotificationsRead\ResumeMarkingNotificationsReadCommand;
use App\Notifications\Contracts\NotificationTargetRegistry as NotificationTargetRegistryContract;
use App\Notifications\NotificationTargetRegistry;
use App\Providers\Concerns\LoadsCoreRoutes;
use App\Records\Contracts\ChangeFeed;
use App\Records\Contracts\RecordProviderRegistration;
use App\Records\MessageLinkSource;
use App\States\Data\ReplyBudget;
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
        InboxMemberRouteRegistry $memberRoutes,
        ActorTypeRegistry $actorTypes,
        GrantRegistry $grants,
        ChangeFeed $changes,
    ): void {
        $this->registerInboxEntry($grants, $memberRoutes, $changes);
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
        $schedule->call($this->resumeMarkingNotificationsRead(...))->everyMinute();
    }

    private function resumeMarkingNotificationsRead(JournalCommandDispatcher $commands): void
    {
        $commands->run('resume marking notifications read', new ResumeMarkingNotificationsReadCommand());
    }

    private function bindInboxAccess(): void
    {
        $this->app->scoped(MessageParticipantSourceContract::class, MessageParticipantSource::class);
        $this->app->scoped(SharedHoldersContract::class, InboxSharedHolderSource::class);
    }

    private function bindDestinationsAndNotifications(): void
    {
        $this->app->singleton(DestinationRegistry::class);
        $this->app->singleton(NotificationTargetRegistry::class);
        $this->app->singleton(NotificationTargetRegistryContract::class, NotificationTargetRegistry::class);
    }

    private function registerInboxEntry(
        GrantRegistry $grants,
        InboxMemberRouteRegistry $routes,
        ChangeFeed $changes,
    ): void {
        $routes->open('communication.');
        $changes->register(MessageChangeSource::class);
        $grants->allowAccesses(GrantRegistry::INBOX_MEMBER, InboxPolicy::class, InboxPolicy::MEMBER_ACCESSES);
        $grants->allowAccesses(GrantRegistry::INBOX_MEMBER, MessagePolicy::class, MessagePolicy::ACCESSES);
        $grants->allowAccesses('provision actor inbox', InboxPolicy::class, [AccessType::Create]);
        $grants->allowAccesses('installation owner', InboxPolicy::class, [AccessType::Create]);
        $grants->allowAccesses(CreateFirstAccountCommand::WORK, InboxPolicy::class, [AccessType::Create]);
        $grants->allowAccesses(RegisterUserCommand::WORK, InboxPolicy::class, [AccessType::Create]);
        $grants->allowAccesses(RestoreFactoryResetOwnerCommand::WORK, InboxPolicy::class, [AccessType::Create]);
        $grants->allowAccesses('terminal registration', InboxPolicy::class, [AccessType::Create]);
        $grants->allowAccesses('driver switch', InboxPolicy::class, InboxPolicy::MESSAGE_ACCESSES);
        $grants->allowAccesses('driver switch', MessagePolicy::class, MessagePolicy::ACCESSES);
        $grants->allowAccesses('child stopped', InboxPolicy::class, InboxPolicy::MESSAGE_ACCESSES);
        $grants->allowAccesses('child stopped', MessagePolicy::class, MessagePolicy::ACCESSES);
    }

    private function declareMessageReads(ReadEntitlementRegistry $reads): void
    {
        $readGrant = ReadEntitlement::grant(InboxPolicy::class, AccessType::Read);

        $reads->declare('messages_read', $readGrant);
        $reads->declare('messages_read_unread', $readGrant);
        $reads->declare('questions_read', $readGrant);
        $reads->declare('inbox_history', $readGrant);
        $reads->declare('attachments_read', $readGrant);
    }

    private function registerMessagePolicies(PolicyCatalogue $policies): void
    {
        $policies->register('Core', new PolicyDefinition(InboxPolicy::class, InboxPolicy::ACCESSES));
        $policies->register('Core', new PolicyDefinition(MessagePolicy::class, MessagePolicy::ACCESSES));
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
