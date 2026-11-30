<?php

declare(strict_types=1);

namespace App\Providers;

use App\Access\Contracts\PolicyCatalogue;
use App\Access\Contracts\ReadEntitlements;
use App\Access\Contracts\SystemEntryPolicies;
use App\Access\Values\PolicyDefinition;
use App\Access\Values\ReadEntitlement;
use App\Actors\Contracts\ActorInboxResolver as ActorInboxResolverContract;
use App\Actors\Contracts\ActorTypes;
use App\Actors\Contracts\PersonalInboxProvisioner as PersonalInboxProvisionerContract;
use App\Actors\PersonalInboxProvisioner;
use App\Agents\AgentNotices;
use App\Agents\Contracts\AgentNotices as AgentNoticesContract;
use App\Agents\Enums\AccessType;
use App\Assignments\AssigneeDefinition;
use App\Assignments\AssignmentDestinationResolver;
use App\Assignments\Contracts\AssignmentDestinationResolver as AssignmentDestinationResolverContract;
use App\Assignments\Contracts\AssignmentRegistration;
use App\Assignments\Contracts\SharedHolders as SharedHoldersContract;
use App\Assignments\DestinationRegistry;
use App\Concerns\LoadsCoreRoutes;
use App\Console\Commands\InstallInboxesCommand;
use App\Engine\EngineListenerSet;
use App\Inboxes\ActorInboxResolver;
use App\Inboxes\Contracts\InboxLookup as InboxLookupContract;
use App\Inboxes\Contracts\InboxMemberPolicies;
use App\Inboxes\Contracts\InboxMemberRoutes;
use App\Inboxes\Contracts\MainInbox as MainInboxContract;
use App\Inboxes\InboxAssignees;
use App\Inboxes\InboxLookup;
use App\Inboxes\MainInbox;
use App\Inboxes\SharedHolders;
use App\Links\MessageLinkRecords;
use App\Messages\Contracts\MessageParticipants as MessageParticipantsContract;
use App\Messages\Contracts\MessageReaderPolicy as MessageReaderPolicyContract;
use App\Messages\MessageParticipants;
use App\Messages\MessageReaderPolicy;
use App\Messages\ReaderWorkProfiles;
use App\Models\Inboxes\Inbox;
use App\Models\Messages\Message;
use App\Notifications\Contracts\NotificationDelivery as NotificationDeliveryContract;
use App\Notifications\Contracts\Notifications as NotificationsContract;
use App\Notifications\Contracts\NotificationTargets as NotificationTargetsContract;
use App\Notifications\NotificationChangeRetention;
use App\Notifications\NotificationDelivery;
use App\Notifications\Notifications;
use App\Notifications\NotificationTargets;
use App\Policies\MessageAdministrationPolicy;
use App\Policies\MessagePolicy;
use App\Processes\Contracts\RunClaims as RunClaimsContract;
use App\Processes\RunClaims;
use App\Records\Contracts\RecordProviderRegistration;
use App\States\Values\AnswerBudget;
use App\Support\ActorDestinationProvider;
use App\Support\InboxDestinationProvider;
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
        $this->app->bind(NotificationDeliveryContract::class, NotificationDelivery::class);
        $this->app->scoped(MessageParticipants::class);
        $this->app->bind(MessageParticipantsContract::class, MessageParticipants::class);
        $this->app->scoped(PersonalInboxProvisionerContract::class, PersonalInboxProvisioner::class);
        $this->app->scoped(ActorInboxResolverContract::class, ActorInboxResolver::class);
        $this->app->scoped(RunClaimsContract::class, RunClaims::class);
        $this->app->scoped(MainInboxContract::class, MainInbox::class);
        $this->app->scoped(InboxLookupContract::class, InboxLookup::class);
        $this->app->bind(MessageReaderPolicyContract::class, MessageReaderPolicy::class);
        $this->app->scoped(ReaderWorkProfiles::class);
        $this->app->scoped(SharedHoldersContract::class, SharedHolders::class);
        $this->app->singleton(DestinationRegistry::class);
        $this->app->scoped(AssignmentDestinationResolverContract::class, AssignmentDestinationResolver::class);
        $this->app->bind(AgentNoticesContract::class, AgentNotices::class);
        $this->app->singleton(NotificationTargets::class);
        $this->app->singleton(NotificationTargetsContract::class, NotificationTargets::class);
        $this->app->bind(NotificationsContract::class, Notifications::class);

        $this->app->singleton(AnswerBudget::class, fn () => new AnswerBudget(
            $this->app->make('config')->integer('journal.hooks.answer_budget'),
        ));
    }

    public function boot(
        RecordProviderRegistration $records,
        PolicyCatalogue $policies,
        ReadEntitlements $reads,
        DestinationRegistry $destinations,
        AssignmentRegistration $assignments,
        NotificationTargets $notificationTargets,
        InboxMemberPolicies $inboxMembers,
        InboxMemberRoutes $memberRoutes,
        EngineListenerSet $engineListeners,
        ActorTypes $actorTypes,
        SystemEntryPolicies $systemEntries,
    ): void {
        $memberRoutes->open('communication.');
        $inboxMembers->allow(MessagePolicy::class);
        $systemEntries->allow('driver switch', MessagePolicy::class);
        $readGrant = ReadEntitlement::grant(MessagePolicy::class);

        $reads->declare('messages_read', $readGrant);
        $reads->declare('messages_read_unread', $readGrant);
        $reads->declare('questions_read', $readGrant);
        $reads->declare('messages_list', $readGrant);
        $reads->declare('messages_context', $readGrant);
        $reads->declare('inbox_history', $readGrant);
        $reads->declare('inbox_counts', $readGrant);
        $reads->declare('attachments_read', $readGrant);

        $policies->register('Core', new PolicyDefinition(
            MessagePolicy::class,
            [AccessType::Read, AccessType::Create, AccessType::Edit],
        ));

        $policies->register('Core', new PolicyDefinition(
            MessageAdministrationPolicy::class,
            [AccessType::Read, AccessType::Edit],
        ));

        $this->commands([InstallInboxesCommand::class]);
        $destinations->register(Inbox::ASSIGNEE_TYPE, InboxDestinationProvider::class);

        $this->app->booted(function () use ($destinations, $actorTypes): void {
            foreach ($actorTypes->types() as $actorType) {
                $destinations->register($actorType, ActorDestinationProvider::class);
            }
        });

        $assignments->registerAssignees(new AssigneeDefinition(Inbox::ASSIGNEE_TYPE, InboxAssignees::class));

        $this->callAfterResolving(
            Schedule::class,
            fn (Schedule $schedule) => $schedule
                ->call(fn (NotificationChangeRetention $pruning) => $pruning->prune(CarbonImmutable::now()))
                ->hourly(),
        );

        $this->loadCoreRoutes('communication/communication.php');
        $records->register(Message::linkType(), MessageLinkRecords::class);
    }
}
