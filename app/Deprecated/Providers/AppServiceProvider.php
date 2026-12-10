<?php

declare(strict_types=1);

namespace App\Deprecated\Providers;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\Contracts\CurrentActor;
use App\Deprecated\Bus\Resolver\LoadUsageLog;
use App\Deprecated\Data\Validation\BuiltValueRuleResolver;
use App\Deprecated\Domains\Bootstrap\TraitRequirementValidator;
use App\Deprecated\Http\ChildPages\ChildPageRegistry;
use App\Deprecated\Http\Home\HomeSourceList;
use App\Deprecated\Http\Home\HomeSourceRegistry;
use App\Deprecated\Http\Home\Sources\AgentsHomeSource;
use App\Deprecated\Http\Layouts\Agents\AgentShowPageLayout;
use App\Deprecated\Http\Pages\Agents\AgentGeneralPage;
use App\Deprecated\Http\Pages\Agents\AgentSessionsPage;
use App\Deprecated\Http\Pages\Agents\AgentSubagentsPage;
use App\Deprecated\Http\Sharing\ShellPropsRegistry;
use App\Deprecated\Installation\AppContext;
use App\Deprecated\Installation\Contracts\AppContext as AppContextContract;
use App\Deprecated\Models\Support\ChildChangeGuard;
use App\Deprecated\Models\Support\HandlerQueryGuard;
use App\Deprecated\Projects\Exceptions\ModelMissing;
use App\Deprecated\Records\Exceptions\RecordUnavailable;
use App\Deprecated\Records\MorphAliasMap;
use App\Deprecated\Setups\SetupProviderRegistry;
use App\Deprecated\Support\Files\Contracts\FileService;
use App\Deprecated\Support\Resolver\Attributes\Load;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Deprecated\Support\Resolver\Attributes\Many;
use App\Deprecated\Support\Resolver\Attributes\Optional;
use App\Deprecated\Support\Resolver\Attributes\Paged;
use App\Deprecated\Support\Resolver\Attributes\Resolve;
use App\Deprecated\Support\Resolver\Attributes\Resolver as ResolverBase;
use App\Deprecated\Support\Resolver\Contracts\Resolver;
use App\Deprecated\Support\Resolver\ResolverContextStack;
use App\Deprecated\Support\Resolver\ResolverFactory;
use App\Deprecated\Support\WorkerHeartbeat;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\Gate;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Container\Container;
use Illuminate\Contracts\Auth\Access\Gate as GateContract;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Foundation\Exceptions\Handler;
use Illuminate\Queue\Events\Looping;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use PhpOption\None;
use PhpOption\Some;
use Spatie\LaravelData\Resolvers\DataValidationRulesResolver;

/**
 * @deprecated
 */
class AppServiceProvider extends ServiceProvider
{
    /**
     * The resolver attributes that make the container build a parameter's whole reader.
     */
    private const array READER_ATTRIBUTES = [
        Resolve::class,
        Many::class,
        Optional::class,
        Paged::class,
        Load::class,
    ];

    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(GateContract::class, $this->gateOfActingActor(...));
        $this->bindGuards();
        $this->bindPageRegistries();
        $this->app->bind(DataValidationRulesResolver::class, BuiltValueRuleResolver::class);
        $this->app->scoped(AppContextContract::class, AppContext::class);
        $this->bindResolvers();

        $this->registerResolvingCallbacks();
    }

    /**
     * The running entry's resolver context, and the resolvers a parameter's attribute asks for.
     */
    private function bindResolvers(): void
    {
        $this->app->scoped(ResolverContextStack::class);
        $this->app->whenHasAttribute(ResolverBase::class, ResolverBase::forParameter(...));
        $this->app->whenHasAttribute(Lock::class, Lock::forParameter(...));

        foreach (self::READER_ATTRIBUTES as $attribute) {
            $this->app->whenHasAttribute(
                $attribute,
                static function (mixed $mark, mixed $app, object $parameter): Resolver {
                    return ResolverFactory::forParameter($parameter);
                },
            );
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(WorkerHeartbeat $heartbeat, ChildPageRegistry $children): void
    {
        $this->configureDefaults();
        $this->refuseDestructiveCommandsOutsideTestDatabases();
        $this->enforceMorphAliases();
        $this->registerAgentTabs($children);
        $this->registerWorkerHeartbeats($heartbeat);
        $this->app->make(HomeSourceRegistry::class)->add(AgentsHomeSource::class);
    }

    private function registerWorkerHeartbeats(WorkerHeartbeat $heartbeat): void
    {
        Event::listen(Looping::class, $heartbeat->record(...));

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule) use ($heartbeat): void {
            $schedule->call($heartbeat->record(...))->name('worker-heartbeat')->everyMinute();
        });
    }

    /**
     * The tabs of an agent's page that core has; domains add their own as they boot.
     */
    private function registerAgentTabs(ChildPageRegistry $children): void
    {
        $children->add(AgentShowPageLayout::class, AgentGeneralPage::class);
        $children->add(AgentShowPageLayout::class, AgentSessionsPage::class);
        $children->add(AgentShowPageLayout::class, AgentSubagentsPage::class);
    }

    /**
     * Every core model is stored in links under the alias its namespace gives (MorphAliasMap), each domain adds its
     * own as it boots (RegisterMorphAliases), and no other class may be stored.
     */
    private function enforceMorphAliases(): void
    {
        $aliases = MorphAliasMap::core();

        Relation::enforceMorphMap($aliases);
    }

    /**
     * The guard over child rows, on in development and in tests.
     */
    private function childChangeGuard(): ChildChangeGuard
    {
        return new ChildChangeGuard($this->app->environment('local', 'testing'));
    }

    /**
     * The log of which loaded relationships each handler read, written in tests only.
     */
    private function loadUsageLog(): LoadUsageLog
    {
        if (! $this->app->environment('testing')) {
            return new LoadUsageLog($this->app->make(FileService::class), None::create());
        }

        $folder = Some::create(LoadUsageLog::FOLDER);

        return new LoadUsageLog($this->app->make(FileService::class), $folder);
    }

    /**
     * The guard over queries a command handler starts on a model itself, on in development and in tests.
     */
    private function handlerQueryGuard(): HandlerQueryGuard
    {
        return new HandlerQueryGuard($this->app->environment('local', 'testing'));
    }

    /**
     * Refuses migrate:fresh, migrate:refresh, migrate:reset and db:wipe when the testing environment points at a
     * database that is not a test database: with no .env.testing, --env=testing falls back to the development database.
     */
    protected function refuseDestructiveCommandsOutsideTestDatabases(): void
    {
        $database = DB::connection()->getDatabaseName();

        DB::prohibitDestructiveCommands(
            $this->app->environment('testing') && ! str_starts_with($database, 'journal_hooks_test'),
        );
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        Model::shouldBeStrict(
            ! app()->isProduction(),
        );

        // A lazy load is one query per model: it is refused in every environment, production too.
        Model::preventLazyLoading();

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults($this->passwordRule(...));
    }

    /**
     * The rule every new password meets in production; none outside it.
     */
    private function passwordRule(): Password|null
    {
        if (! $this->app->isProduction()) {
            return null;
        }

        return Password::min(12)->mixedCase()->letters()->numbers()->symbols()->uncompromised();
    }

    private function bindPageRegistries(): void
    {
        $this->app->singleton(
            ChildPageRegistry::class,
            fn () => new ChildPageRegistry(self::madeByCurrentContainer(...)),
        );

        $this->app->singleton(HomeSourceRegistry::class);
        $this->app->singleton(ShellPropsRegistry::class);
        $this->app->singleton(SetupProviderRegistry::class);
        $this->app->scoped(HomeSourceList::class);
    }

    /**
     * A class made by the container of the request in hand, which an Octane worker swaps for every request.
     */
    private static function madeByCurrentContainer(string $class): object
    {
        return Container::getInstance()->make($class);
    }

    private function bindGuards(): void
    {
        $this->app->singleton(TraitRequirementValidator::class);
        $this->app->singleton(ChildChangeGuard::class, $this->childChangeGuard(...));
        $this->app->singleton(HandlerQueryGuard::class, $this->handlerQueryGuard(...));
        $this->app->singleton(LoadUsageLog::class, $this->loadUsageLog(...));
    }

    private function registerResolvingCallbacks(): void
    {
        // A row a model could not find answers as an unavailable record outside a command too.
        $this->app->afterResolving(Handler::class, function (Handler $handler): void {
            $handler->map(ModelMissing::class, RecordUnavailable::forMissing(...));
        });

        $this->app->resolving(function (mixed $resolved): void {
            if ($this->isResolvedObject($resolved)) {
                $this->app->make(TraitRequirementValidator::class)->assertMetBy($resolved::class);
            }
        });
    }

    /**
     * Laravel's Gate, whose user is whoever acts now, read from the container of the work in hand: under Octane each
     * request runs in a container of its own, which holds that request's actor. It is bound first, so every policy a
     * provider registers lands on it.
     */
    private function gateOfActingActor(Application $app): Gate
    {
        return new Gate($app, static fn (): ActorReference|null => self::actingActor(Container::getInstance()));
    }

    private static function actingActor(Container $container): ActorReference|null
    {
        $actors = $container->make(CurrentActor::class);

        if ($actors->hasActor()) {
            return $actors->actor();
        }

        return null;
    }

    /** @phpstan-assert-if-true object $resolved */
    private function isResolvedObject(mixed $resolved): bool
    {
        return is_object($resolved);
    }
}
