<?php

declare(strict_types=1);

namespace App\Providers;

use App\Access\AccessConfiguration;
use App\Access\Actions\CreateNewUser;
use App\Access\Actions\ResetUserPassword;
use App\Access\AdmittedAudience;
use App\Access\Contracts\AuthoritySource;
use App\Access\Contracts\GrantRegistry;
use App\Access\Contracts\Policy;
use App\Access\Contracts\PolicyCatalogue;
use App\Access\Dtos\PolicyDefinition;
use App\Access\InboxMemberRouteRegistry;
use App\Access\Models\Passkey;
use App\Access\Models\User;
use App\Access\Policies\UserAccountPolicy;
use App\Access\PresentUserCounter;
use App\Access\UserActorProvider;
use App\Access\UserAssigneeProvider;
use App\Access\UserVisibility;
use App\Actors\ActorProviderRegistry;
use App\Actors\ActorReference;
use App\Actors\Contracts\ActiveActorCounterRegistry;
use App\Actors\Contracts\Actor;
use App\Actors\Contracts\ActorProviderRegistration;
use App\Actors\Contracts\CurrentActor;
use App\Agents\Enums\AccessType;
use App\Assignments\AssigneeDefinition;
use App\Assignments\Contracts\AssignmentRegistration;
use App\Http\Responses\SignOutResponse;
use App\Inboxes\Contracts\InboxMemberRouteRegistry as InboxMemberRoutesContract;
use App\Messages\Contracts\AdmittedAudience as AdmittedRecipientsContract;
use App\Resolvers\Access\UserResolver;
use App\States\Engine\Engine\EngineAccess;
use App\Support\Reflection\Contracts\TypeReflector;
use Illuminate\Auth\Access\Gate;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Auth\Access\Gate as GateContract;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\LogoutResponse;
use Laravel\Fortify\Fortify;
use Laravel\Passkeys\Passkeys;
use PhpOption\Option;
use PhpOption\Some;

class AccessServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(AdmittedRecipientsContract::class, AdmittedAudience::class);
        $this->app->singleton(InboxMemberRoutesContract::class, InboxMemberRouteRegistry::class);
        $this->app->bind(LogoutResponse::class, SignOutResponse::class);

        // The owner's row is read on the first use of the settings, never while a service that holds them is built.
        $this->app->scoped(AccessConfiguration::class, $this->lazyAccessSettings(...));

        $this->app->scoped(UserAssigneeProvider::class);
        $this->app->singleton(GateContract::class, $this->gateOfActingActor(...));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(
        ActorProviderRegistration $actors,
        ActiveActorCounterRegistry $presentActors,
        AssignmentRegistration $assignments,
        PolicyCatalogue $policies,
        GateContract $gate,
    ): void {
        $this->registerUserProviders($actors, $presentActors, $assignments, $policies);
        $gate->before($this->decideByGrant(...));
        $this->app->booted(fn () => $this->registerPolicies($gate, $policies));
        $this->configureActions();
        $this->configureRateLimiting();
    }

    /**
     * Laravel's Gate, whose user is whoever acts in this request, so every ability is asked for the acting actor.
     */
    private function gateOfActingActor(Application $app): Gate
    {
        return new Gate($app, fn (): ActorReference|null => $this->actingActor($app));
    }

    private function actingActor(Application $app): ActorReference|null
    {
        $actors = $app->make(CurrentActor::class);

        if ($actors->hasActor()) {
            return $actors->actor();
        }

        return null;
    }

    /**
     * Every journal policy guards its model through the Gate.
     */
    private function registerPolicies(GateContract $gate, PolicyCatalogue $policies): void
    {
        foreach ($policies->definitions() as $definition) {
            $gate->policy($definition->model(), $definition->policy);
        }
    }

    /**
     * The Gate's first say on an access of a journal policy: refused when the caller's authority does not hold it,
     * allowed when the authority holds everything or the policy has no method of its own for it; otherwise the
     * policy's method decides on the record.
     *
     * @param  array<int, mixed>  $arguments
     */
    private function decideByGrant(mixed $caller, string $ability, array $arguments): bool|null
    {
        $access = AccessType::ofAbility($ability);
        $subject = $arguments[0] ?? null;

        if (! $caller instanceof Actor || $access->isEmpty() || $subject === null) {
            return null;
        }

        $policy = $this->app->make(GateContract::class)->getPolicyFor($subject);

        if (! $policy instanceof Policy) {
            return null;
        }

        return $this->grantDecision($caller, $policy::class, $access->get());
    }

    /**
     * @param  class-string<Policy>  $policy
     */
    private function grantDecision(Actor $caller, string $policy, AccessType $access): bool|null
    {
        $authority = $this->authorityOf($caller);

        if ($authority->isEmpty()) {
            return false;
        }

        if ($this->app->make(EngineAccess::class)->isGranted() || $authority->get()->isUnrestricted()) {
            return true;
        }

        $this->app->make(PolicyCatalogue::class)->assertGrantable($policy, $access);

        if (! $authority->get()->holds($policy, $access, $this->app->make(GrantRegistry::class))) {
            return false;
        }

        if (method_exists($policy, $access->ability())) {
            return null;
        }

        return true;
    }

    /**
     * The acting actor's installed authority, or the stored authority of another actor; none when it holds none.
     *
     * @return Option<AuthoritySource>
     */
    private function authorityOf(Actor $caller): Option
    {
        $actors = $this->app->make(CurrentActor::class);
        $isActing = $actors->hasActor() && $actors->actor()->isSameAs(ActorReference::of($caller));

        if ($isActing) {
            return Some::create($actors->authority());
        }

        return $this->app->make(ActorProviderRegistry::class)->authorityOf($caller);
    }

    /**
     * Configure Fortify actions.
     */
    private function configureActions(): void
    {
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::createUsersUsing(CreateNewUser::class);
        Passkeys::usePasskeyModel(Passkey::class);
    }

    /**
     * Configure rate limiting.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('two-factor', function (Request $request) {
            $session = $request->session();
            $loginId = $session->get('login.id');

            return Limit::perMinute(5)->by($loginId);
        });

        RateLimiter::for('login', function (Request $request) {
            $throttleKey = Str::transliterate($request->string(Fortify::username())->lower().'|'.$request->ip());

            return Limit::perMinute(5)->by($throttleKey);
        });

        RateLimiter::for('passkeys', $this->passkeyLimit(...));
    }

    private function ownerId(mixed $email): string|null
    {
        if (! is_string($email)) {
            return null;
        }

        return UserResolver::ownerIdFor($email)->resolve();
    }

    private function lazyAccessSettings(): AccessConfiguration
    {
        return $this->app->make(TypeReflector::class)
            ->of(AccessConfiguration::class)
            ->newLazyGhost($this->initializeAccessSettings(...));
    }

    private function initializeAccessSettings(AccessConfiguration $settings): void
    {
        $ownerEmail = $this->app->make('config')->get('journal.access.owner_email');
        $settings->__construct($this->ownerId($ownerEmail));
    }

    /**
     * Passkey sign-ins are limited per credential and address, or per session when no credential is named.
     */
    private function passkeyLimit(Request $request): Limit
    {
        $credential = $request->string('credential.id')->whenEmpty(fn () => str($request->session()->getId()));

        return Limit::perMinute(10)->by("{$credential}|{$request->ip()}");
    }

    private function registerUserProviders(
        ActorProviderRegistration $actors,
        ActiveActorCounterRegistry $presentActors,
        AssignmentRegistration $assignments,
        PolicyCatalogue $policies,
    ): void {
        $actors->register(User::class, UserActorProvider::class);
        $assignments->registerAssignees(new AssigneeDefinition(User::storedType(), UserAssigneeProvider::class));
        $policies->register('Core', new PolicyDefinition(UserAccountPolicy::class, [AccessType::Edit]));
        $actors->registerVisibility(User::class, UserVisibility::class);
        $presentActors->register(PresentUserCounter::class);
    }
}
