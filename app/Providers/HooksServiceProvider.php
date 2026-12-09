<?php

declare(strict_types=1);

namespace App\Providers;

use App\Access\Contracts\StackAdmission as StackAdmissionContract;
use App\Access\StackAdmission;
use App\Access\StateEvents\StateEventScope;
use App\Actors\ActorGuidance;
use App\Actors\Contracts\ActorGuidance as ActorGuidanceContract;
use App\Actors\Contracts\ActorProviderRegistration;
use App\Actors\Contracts\ActorVisibility;
use App\Agents\AgentContext;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentStackRecord;
use App\Agents\States\Delivery\StateDeliveryFactStaging;
use App\Agents\States\Delivery\StateEventDispatcher;
use App\Bus\Contracts\Events\FactStaging;
use App\Bus\Contracts\StatePushOwner;
use App\Drivers\Contracts\DriverAdapterRegistry as DriverAdapterRegistryContract;
use App\Drivers\Hooks\ContextBudget;
use App\Drivers\Hooks\DriverAdapterRegistry;
use App\Drivers\Hooks\Exceptions\RetentionTooShort;
use App\Drivers\Hooks\Hook\HookRetryWindow;
use App\Drivers\Models\HookCall;
use App\Models\Support\AgentSessionScope;
use App\Processes\Contracts\StopPlanner;
use App\Processes\NoStopPreparation;
use App\Processes\Readers\Contracts\Work\WorkProgress as WorkProgressContract;
use App\Processes\Readers\WorkProgress;
use App\Projects\Contracts\Work\StackTransaction as StackTransactionContract;
use App\Providers\Concerns\LoadsCoreRoutes;
use App\Sessions\Exceptions\InvalidBaseState;
use App\Sessions\Models\StopVerification;
use App\Sessions\States\Support\SessionBaseStateFactory;
use App\Skills\Contracts\Work\StackTransactionRunner;
use App\States\ActorStackSessionProvider;
use App\States\AgentState;
use App\States\CallerStackTargetReader;
use App\States\Contracts\FrameFactory as FrameFactoryContract;
use App\States\Contracts\ScriptMomentRunner;
use App\States\Contracts\StackInspector as StackInspectorContract;
use App\States\Contracts\StateBuilder as StateBuilderContract;
use App\States\Contracts\StateTypeCatalogue as StateTypeCatalogueContract;
use App\States\Contracts\Work\CallerStackTargetReader as CallerStackTargetsContract;
use App\States\Contracts\Work\CurrentState as CurrentStateContract;
use App\States\Contracts\Work\IncomingWorkRegistry as IncomingWorkRegistryContract;
use App\States\Contracts\Work\UserStack as UserStackContract;
use App\States\CurrentState;
use App\States\Declarations\StateMethodRegistry;
use App\States\FrameFactory;
use App\States\IncomingWorkRegistry;
use App\States\NoScriptMomentRunner;
use App\States\RootState;
use App\States\StackInspector;
use App\States\StackStatePushService;
use App\States\StackTransaction;
use App\States\StartPayloads\SessionStart;
use App\States\StateBuilder;
use App\States\StateCatalog\StateTypeRegistry;
use App\States\StateTypeCatalogue;
use App\States\StateTypeRegistryBuilder;
use App\States\UserStack;
use App\Support\Reflection\Reflector;
use App\Support\StackOperationDeadline;
use Illuminate\Container\Container;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Events\Dispatcher as LaravelEventDispatcher;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

/**
 * Binds the state types and the retry window once per worker, and the state factory once per request,
 * and limits both Hooks models to the current agent and session each time a model boots.
 */
final class HooksServiceProvider extends ServiceProvider
{
    use LoadsCoreRoutes;

    public function register(): void
    {
        $this->bindStateEventDispatcher();
        $this->bindStackTargets();
        $this->app->scoped(StatePushOwner::class, StackStatePushService::class);
        $this->bindStackAccess();
        $this->app->bind(UserStackContract::class, UserStack::class);
        $this->bindStateDeclarations();
        $this->bindHookWork();
        $this->bindHookBudgets();
    }

    public function boot(
        Dispatcher $events,
        ActorProviderRegistration $actors,
    ): void {
        $actors->registerStackSessions(Agent::class, ActorStackSessionProvider::class);
        $this->loadCoreRoutes('hooks/hooks.php');

        $this->assertCallsOutlastRetries();

        $scope = new AgentSessionScope(
            static fn () => Container::getInstance()->make(ActorVisibility::class),
            static fn () => Container::getInstance()->make(AgentContext::class),
        );

        foreach ([
            AgentStackRecord::class,
            HookCall::class,
            StopVerification::class,
        ] as $model) {
            $events->listen("eloquent.booted: {$model}", fn () => $model::addGlobalScope($scope));
        }
    }

    /**
     * The base states config/journal.php lists, read once at boot; a list that does not start with the profile state,
     * or names a class that is no state starting from its session, fails the boot.
     *
     * @param  array<array-key, mixed>  $entries
     * @return list<class-string<AgentState>>
     *
     * @throws InvalidBaseState
     */
    private static function baseStatesOf(array $entries): array
    {
        $states = array_values(array_map(self::baseStateOf(...), $entries));

        if (($states[0] ?? null) !== RootState::class) {
            throw InvalidBaseState::notRootFirst();
        }

        return $states;
    }

    /**
     * @return class-string<AgentState>
     *
     * @throws InvalidBaseState
     */
    private static function baseStateOf(mixed $entry): string
    {
        if (self::hasInvalidStopStateClass($entry)) {
            throw InvalidBaseState::for(self::entryName($entry));
        }

        if (self::hasInvalidStateType($entry)) {
            throw InvalidBaseState::for($entry);
        }

        return Reflector::of($entry)->name();
    }

    /**
     * Refuses a hook call retention that a retry could outlive: a pruned call must be too old to be retried as new.
     *
     * @throws RetentionTooShort
     */
    private function assertCallsOutlastRetries(): void
    {
        $hookCallDays = $this->app->make('config')->integer('journal.hooks.hook_call_days');
        $retrySeconds = $this->app->make('config')->integer('journal.hooks.retry_seconds');

        if (self::expiresWithinRetries($hookCallDays, $retrySeconds)) {
            throw RetentionTooShort::forDays($hookCallDays, $retrySeconds);
        }
    }

    private static function expiresWithinRetries(int $callDays, int $retrySeconds): bool
    {
        return $callDays * 86400 <= $retrySeconds;
    }

    private static function entryName(mixed $entry): string
    {
        if (self::isEntryText($entry)) {
            return $entry;
        }

        return get_debug_type($entry);
    }

    /**
     * Laravel's event dispatcher wrapped so a fact also reaches the agent states that listen for it.
     */
    private static function stateEventDispatcher(LaravelEventDispatcher $events): StateEventDispatcher
    {
        return StateEventDispatcher::fromDispatcher(
            $events,
            static fn (): StateEventScope => Container::getInstance()->make(StateEventScope::class),
        );
    }

    private function bindStackTargets(): void
    {
        $this->app->bind(CallerStackTargetsContract::class, CallerStackTargetReader::class);
        $this->app->bind(StateBuilderContract::class, StateBuilder::class);
    }

    private function bindStackAccess(): void
    {
        $this->app->bind(CurrentStateContract::class, CurrentState::class);
        $this->app->bind(StackTransactionRunner::class, StackTransaction::class);
    }

    private function bindStateDeclarations(): void
    {
        $this->app->bind(StackInspectorContract::class, StackInspector::class);
        $this->app->bind(StackTransactionContract::class, StackTransaction::class);
        $this->app->bind(StateTypeCatalogueContract::class, StateTypeCatalogue::class);

        $this->app->singleton(IncomingWorkRegistry::class);
        $this->app->singleton(IncomingWorkRegistryContract::class, IncomingWorkRegistry::class);

        $this->app->singleton(StateTypeCatalogue::class);
        $this->app->singleton(StateTypeRegistry::class, self::stateTypeRegistry(...));
        $this->app->singleton(StateMethodRegistry::class);

        $this->app->when(SessionBaseStateFactory::class)
            ->needs('$baseStates')
            ->give(self::baseStatesOf($this->app->make(Repository::class)->array('journal.sessions.base_states')));
    }

    private function bindHookWork(): void
    {
        $this->app->bind(FactStaging::class, StateDeliveryFactStaging::class);
        $this->app->bind(WorkProgressContract::class, WorkProgress::class);

        $this->app->bind(DriverAdapterRegistryContract::class, DriverAdapterRegistry::class);
        $this->app->scoped(StackAdmissionContract::class, StackAdmission::class);
        $this->app->bindIf(StopPlanner::class, NoStopPreparation::class);
        $this->app->bindIf(ScriptMomentRunner::class, NoScriptMomentRunner::class);
        $this->app->bind(ActorGuidanceContract::class, ActorGuidance::class);
    }

    private function bindHookBudgets(): void
    {
        $this->app->scoped(FrameFactoryContract::class, FrameFactory::class);

        $this->app->singleton(
            StackOperationDeadline::class,
            fn () => new StackOperationDeadline(
                $this->app->make('config')->integer('journal.hooks.operation_deadline_milliseconds'),
            ),
        );

        $this->app->singleton(
            ContextBudget::class,
            fn () => new ContextBudget($this->app->make('config')->integer('journal.hooks.context_budget_characters')),
        );

        $this->app->singleton(
            HookRetryWindow::class,
            fn () => new HookRetryWindow($this->app->make('config')->integer('journal.hooks.retry_seconds')),
        );
    }

    private function bindStateEventDispatcher(): void
    {
        $this->app->extend('events', self::stateEventDispatcher(...));
        Event::clearResolvedInstance('events');
    }

    /** @phpstan-assert-if-true string $entry */
    private static function isEntryText(mixed $entry): bool
    {
        return is_string($entry);
    }

    /** @phpstan-assert-if-false =class-string $entry */
    private static function hasInvalidStopStateClass(mixed $entry): bool
    {
        return ! is_string($entry) || ! Reflector::exists($entry);
    }

    /** @phpstan-assert-if-false =class-string<AgentState> $type */
    private static function hasInvalidStateType(string $type): bool
    {
        return ! Reflector::extendsType($type, AgentState::class)
            || ! StateBuilder::startsFrom($type, SessionStart::class);
    }

    private static function stateTypeRegistry(Application $app): StateTypeRegistry
    {
        return $app->make(StateTypeRegistryBuilder::class)->build();
    }
}
