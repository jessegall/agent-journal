<?php

declare(strict_types=1);

namespace App\Deprecated\Providers;

use App\Deprecated\Actors\ActorDestinationProvider;
use App\Deprecated\Actors\Contracts\ActorTypeRegistry;
use App\Deprecated\Assignments\AssigneeDefinition;
use App\Deprecated\Assignments\Contracts\AssignmentRegistration;
use App\Deprecated\Assignments\Contracts\SharedHolderQuery as SharedHoldersContract;
use App\Deprecated\Assignments\DestinationRegistry;
use App\Deprecated\Bus\Contracts\JournalCommandDispatcher;
use App\Deprecated\Console\Commands\InstallInboxesCommand;
use App\Inboxes\Contracts\InboxMemberRouteRegistry;
use App\Inboxes\InboxAssigneeProvider;
use App\Inboxes\InboxDestinationProvider;
use App\Inboxes\InboxSharedHolderSource;
use App\Inboxes\Models\Inbox;
use App\Messages\Contracts\MessageParticipantSource as MessageParticipantSourceContract;
use App\Messages\Message\MessageParticipantSource;
use App\Messages\MessageChangeSource;
use App\Messages\Models\Message;
use App\Deprecated\Notifications\Commands\ResumeMarkingNotificationsRead\ResumeMarkingNotificationsReadCommand;
use App\Deprecated\Notifications\Contracts\NotificationTargetRegistry as NotificationTargetRegistryContract;
use App\Deprecated\Notifications\NotificationTargetRegistry;
use App\Deprecated\Providers\Concerns\LoadsCoreRoutes;
use App\Deprecated\Records\Contracts\ChangeFeed;
use App\Deprecated\Records\Contracts\RecordProviderRegistration;
use App\Deprecated\Records\MessageLinkSource;
use App\Deprecated\States\Data\ReplyBudget;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\ServiceProvider;

/**
 * Core's messaging between actors: messages, their reads and the inboxes they are sent into.
 *
 * @deprecated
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
        DestinationRegistry $destinations,
        AssignmentRegistration $assignments,
        NotificationTargetRegistry $notificationTargets,
        InboxMemberRouteRegistry $memberRoutes,
        ActorTypeRegistry $actorTypes,
        ChangeFeed $changes,
    ): void {
        $this->registerInboxEntry($memberRoutes, $changes);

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
        InboxMemberRouteRegistry $routes,
        ChangeFeed $changes,
    ): void {
        $routes->open('communication.');
        $changes->register(MessageChangeSource::class);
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
