<?php

declare(strict_types=1);

namespace App\Providers;

use App\Bus\Enums\CommandEntry;
use App\Bus\Contracts\JournalCommandDispatcher;
use App\Agents\Commands\WatchUnwatchedTurns\WatchUnwatchedTurnsCommand;
use App\Access\Contracts\AgentAuthority as AgentAuthorityContract;
use App\Access\Contracts\AuthorizerProviderRegistry;
use App\Access\Contracts\PolicyCatalogue;
use App\Access\Contracts\ReadGrant as ReadGrantContract;
use App\Access\Dtos\PolicyDefinition;
use App\Access\ReadGrant;
use App\Access\Repositories\Support\AgentAuthority;
use App\Access\System\SystemEntryPolicyRegistry;
use App\Accounts\AccountSignInService;
use App\Accounts\Policies\AccountPolicy;
use App\Actors\ActiveActorCounterRegistry;
use App\Actors\ActorAttention;
use App\Actors\Contracts\ActorAttention as ActorAttentionContract;
use App\Actors\Contracts\ActorProviderRegistration;
use App\Agents\Activity\Contracts\ActivityLog as ActivityLogContract;
use App\Agents\ActivityLog;
use App\Agents\ActivityRetention;
use App\Agents\AgentActorProvider;
use App\Agents\AgentAssigneeProvider;
use App\Agents\AgentCatalogue;
use App\Agents\AgentContext;
use App\Agents\AgentSessionCounter;
use App\Agents\AgentStopService;
use App\Agents\AgentVisibility;
use App\Agents\Contracts\RunningToolTracker as RunningToolsContract;
use App\Agents\Enums\AccessType;
use App\Agents\Models\Agent;
use App\Agents\Policies\ActivityPolicy;
use App\Agents\Policies\AgentPolicy;
use App\Agents\Repositories\AgentRepository;
use App\Agents\RequestSession;
use App\Agents\RunningToolTracker;
use App\Agents\TurnStartService;
use App\Assignments\AssigneeDefinition;
use App\Assignments\Contracts\AssignmentRegistration;
use App\Bus\Routines\Jobs\RoutineTicker;
use App\Bus\Routines\RoutineQueue;
use App\Bus\Routines\RoutineRegistry;
use App\Drivers\Enums\PruneTrigger;
use App\Drivers\Jobs\RunOrphanedContainerPruner;
use App\Drivers\Routines\AgentContainerRegistration;
use App\Inboxes\Contracts\DepartingInboxSource;
use App\Inboxes\KeptInboxParticipation;
use App\Providers\Concerns\LoadsCoreRoutes;
use App\Sessions\AgentClientConfiguration;
use App\Sessions\Contracts\AgentCallContext;
use App\Sessions\Contracts\AgentCatalogue as AgentCatalogueContract;
use App\Sessions\Contracts\AgentRepository as AgentRepositoryContract;
use App\Sessions\Contracts\CurrentSession;
use App\Sessions\Contracts\SessionPolicyReader as SessionPolicyReaderContract;
use App\Sessions\Contracts\SessionProvenance as SessionProvenanceContract;
use App\Sessions\Contracts\SessionTokenSource as SessionTokenSourceContract;
use App\Sessions\Exceptions\AgentContextMissing;
use App\Sessions\SessionPolicyReader;
use App\Sessions\SessionProvenance;
use App\Sessions\SessionTokenSource;
use App\Sessions\StartEnvironment;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Container\Container;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\ServiceProvider;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Gives each request its own agent context, which only the agent middleware fills; without it, asking for one fails.
 * A start runs in a plain transaction until another domain supplies a bounded one. Agents are registered as holders
 * of assigned work.
 */
final class AgentsServiceProvider extends ServiceProvider
{
    use LoadsCoreRoutes;

    public function register(): void
    {
        $this->bindAgentReads();

        $this->bindSessionContext();

        $this->app->scoped(ActorAttentionContract::class, ActorAttention::class);
        $this->app->scoped(AgentContext::class, AgentContextMissing::throwing()->forRequest());
        $this->app->scoped(AgentAssigneeProvider::class);
        $this->app->bind(AgentAuthorityContract::class, AgentAuthority::class);

        $this->bindSessionAdmission();

    }

    public function boot(
        SystemEntryPolicyRegistry $systemEntries,
        AssignmentRegistration $assignments,
        ActorProviderRegistration $actors,
        ActiveActorCounterRegistry $presentActors,
        AuthorizerProviderRegistry $authorizers,
        PolicyCatalogue $policies,
        Dispatcher $events,
        RoutineQueue $routines,
        RoutineRegistry $registry,
        AgentContainerRegistration $containers,
    ): void {
        $containers->register($registry);

        $this->callAfterResolving(
            Schedule::class,
            fn (Schedule $schedule) => $this->scheduleActivityPruning($schedule, $routines),
        );

        $this->registerAgentPolicies($policies);

        $this->allowSystemEntries($systemEntries);
        $this->registerAgentActors($actors);
        $this->loadCoreRoutes('agents/agents.php');

        $this->registerAgentAssignments($assignments);
        $presentActors->register(AgentSessionCounter::class);
    }

    /**
     * The request's session, reading and keeping the agent context in the container.
     */
    private static function requestSession(Container $app): RequestSession
    {
        return new RequestSession(
            static fn (): Option => self::agentContextIn($app),
            static fn (Option $context) => self::keepAgentContext($app, $context),
        );
    }

    /**
     * The agent context the request resolved; none before the agent middleware fills it.
     *
     * @return Option<AgentContext>
     */
    private static function agentContextIn(Container $app): Option
    {
        if (! $app->resolved(AgentContext::class)) {
            return None::create();
        }

        return new Some($app->make(AgentContext::class));
    }

    /**
     * @param  Option<AgentContext>  $context
     */
    private static function keepAgentContext(Container $app, Option $context): void
    {
        if ($context->isEmpty()) {
            $app->forgetInstance(AgentContext::class);

            return;
        }

        $app->instance(AgentContext::class, $context->get());
    }

    private function scheduleActivityPruning(Schedule $schedule, RoutineQueue $routines): void
    {
        $schedule->call(fn (AccountSignInService $signIns) => $signIns->queuePending())->everyMinute();
        $schedule->call(fn (JournalCommandDispatcher $commands) => $commands->runAsJournal(CommandEntry::DriverWorker, 'turn watch', new WatchUnwatchedTurnsCommand()))->everyMinute();
        $schedule->call(fn (AgentStopService $stops) => $stops->queueDeparting())->everyMinute();
        $schedule->call(fn (ActivityRetention $pruning) => $pruning->prune())->hourly();

        $schedule->job(new RunOrphanedContainerPruner(PruneTrigger::Periodic))->everyTenMinutes();

        if ($routines->isEnabled()) {
            $schedule->job(new RoutineTicker())->everySecond();
        }
    }

    private function bindAgentReads(): void
    {
        $this->app->bind(AgentCatalogueContract::class, AgentCatalogue::class);
        $this->app->bind(ActivityLogContract::class, ActivityLog::class);
        $this->app->bind(ReadGrantContract::class, ReadGrant::class);
        $this->app->bind(AgentRepositoryContract::class, AgentRepository::class);
        $this->app->bind(RunningToolsContract::class, RunningToolTracker::class);
    }

    private function bindSessionContext(): void
    {
        $this->app->scoped(RequestSession::class, self::requestSession(...));

        $this->app->alias(RequestSession::class, CurrentSession::class);
        $this->app->alias(RequestSession::class, AgentCallContext::class);
        $this->app->bindIf(DepartingInboxSource::class, KeptInboxParticipation::class);
    }

    private function bindSessionAdmission(): void
    {
        $this->app->bind(SessionPolicyReaderContract::class, SessionPolicyReader::class);
        $this->app->bind(SessionProvenanceContract::class, SessionProvenance::class);

        $this->app->bind(StartEnvironment::class, StartEnvironment::ofCurrentProcess(...));
        $this->app->bind(SessionTokenSourceContract::class, SessionTokenSource::class);

        $this->app->bind(
            AgentClientConfiguration::class,
            fn ($app) => $app->make(SessionTokenSourceContract::class)->forCurrentStart(),
        );
    }

    private function registerAgentPolicies(PolicyCatalogue $policies): void
    {
        $policies->register('Core', new PolicyDefinition(ActivityPolicy::class, [AccessType::Read]));

        $policies->register('Core', new PolicyDefinition(
            AgentPolicy::class,
            [
                ...AgentPolicy::AGENT_ACCESSES,
                ...AgentPolicy::CLEANUP_ACCESSES,
                AccessType::ControlAgentTerminal,
                AccessType::ConfigureAgentDispatch,
            ],
        ));

    }

    private function allowSystemEntries(SystemEntryPolicyRegistry $entries): void
    {
        $entries->allowAccesses('account reconciliation', AgentPolicy::class, AgentPolicy::CLEANUP_ACCESSES);
        $entries->allowAccesses('driver switch', AgentPolicy::class, AgentPolicy::AGENT_ACCESSES);
        $entries->allowAccesses('terminal registration', AgentPolicy::class, AgentPolicy::AGENT_ACCESSES);
        $entries->allow(TurnStartService::CLAIM_ENTRY, AccountPolicy::class);
    }

    private function registerAgentActors(ActorProviderRegistration $actors): void
    {
        $actors->register(Agent::class, AgentActorProvider::class);
        $actors->registerLabels(Agent::class, AgentRepository::class);
        $actors->registerVisibility(Agent::class, AgentVisibility::class);
    }

    private function registerAgentAssignments(AssignmentRegistration $assignments): void
    {
        $assignments->registerAssignees(new AssigneeDefinition(Agent::storedType(), AgentAssigneeProvider::class));
    }
}
