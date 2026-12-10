<?php

declare(strict_types=1);

namespace App\Providers;

use App\Access\AccessConfiguration;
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
use App\Access\UserActorProvider;
use App\Access\UserAssigneeProvider;
use App\Access\UserVisibility;
use App\Actors\ActorProviderRegistry;
use App\Actors\ActorReference;
use App\Actors\Contracts\Actor;
use App\Actors\Contracts\ActorProviderRegistration;
use App\Actors\Contracts\CurrentActor;
use App\Agents\Enums\AccessType;
use App\Assignments\AssigneeDefinition;
use App\Assignments\Contracts\AssignmentRegistration;
use App\Http\Resolvers\Access\SetupOwnerResolver;
use App\Http\Resolvers\Access\UserByEmailResolver;
use App\Http\Responses\Access\SignedInResponse;
use App\Http\Responses\Access\TooManyTriesResponse;
use App\Http\Responses\Access\TwoFactorCheckedResponse;
use App\Http\Responses\Access\TwoFactorTurnedOnResponse;
use App\Http\Responses\Access\WrongCodeResponse;
use App\Http\Responses\SignOutResponse;
use App\Inboxes\Contracts\InboxMemberRouteRegistry as InboxMemberRoutesContract;
use App\Messages\Contracts\AdmittedAudience as AdmittedRecipientsContract;
use App\States\Engine\Engine\EngineAccess;
use App\Support\Reflection\Contracts\TypeReflector;
use App\Support\Reflection\Reflector;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Container\Container;
use Illuminate\Contracts\Auth\Access\Gate as GateContract;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Contracts\FailedTwoFactorLoginResponse;
use Laravel\Fortify\Contracts\LockoutResponse;
use Laravel\Fortify\Contracts\LoginResponse;
use Laravel\Fortify\Contracts\LogoutResponse;
use Laravel\Fortify\Contracts\TwoFactorConfirmedResponse;
use Laravel\Fortify\Contracts\TwoFactorEnabledResponse;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse;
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
        $this->bindSignInResponses();

        // The owner's row is read on the first use of the settings, never while a service that holds them is built.
        $this->app->scoped(AccessConfiguration::class, $this->lazyAccessSettings(...));

        $this->app->scoped(UserAssigneeProvider::class);
    }

    /**
     * The journal's own answers to each step of signing in and out, in place of Fortify's.
     */
    private function bindSignInResponses(): void
    {
        $this->app->bind(LogoutResponse::class, SignOutResponse::class);
        $this->app->bind(LoginResponse::class, SignedInResponse::class);
        $this->app->bind(TwoFactorLoginResponse::class, SignedInResponse::class);
        $this->app->bind(LockoutResponse::class, TooManyTriesResponse::class);
        $this->app->bind(FailedTwoFactorLoginResponse::class, WrongCodeResponse::class);
        $this->app->bind(TwoFactorEnabledResponse::class, TwoFactorTurnedOnResponse::class);
        $this->app->bind(TwoFactorConfirmedResponse::class, TwoFactorCheckedResponse::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(
        ActorProviderRegistration $actors,
        AssignmentRegistration $assignments,
        GateContract $gate,
    ): void {
        $this->registerUserProviders($actors, $assignments);
        $gate->before($this->allowAccess(...));
        $this->configureActions();
        $this->configureRateLimiting();
    }

    /**
     * Configure Fortify actions.
     */
    /**
     * Every access a signed-in actor asks for is allowed until authorization lives at the MCP edge; an ability that
     * is no access, such as using the journal, is left to its policy.
     */
    private function allowAccess(mixed $caller, string $ability): bool|null
    {
        $isAccess = AccessType::ofAbility($ability)->isDefined();

        return $caller instanceof Actor && $isAccess ? true : null;
    }

    private function configureActions(): void
    {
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

        RateLimiter::for('passkeys', $this->passkeyLimit(...));
    }

    /**
     * The owner: the account of the configured owner email, or, on a journal that configures none, the owner account
     * setup made.
     */
    private function ownerId(mixed $email): string|null
    {
        if ($this->isEmailText($email)) {
            return self::idOf(UserByEmailResolver::withEmail($email)->resolve());
        }

        return self::idOf(SetupOwnerResolver::now()->resolve());
    }

    /**
     * @param  Option<User>  $owner
     */
    private static function idOf(Option $owner): string|null
    {
        return $owner->map(static fn (User $user) => $user->id)->getOrElse(null);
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

    private function registerUserProviders(ActorProviderRegistration $actors, AssignmentRegistration $assignments): void
    {
        $actors->register(User::class, UserActorProvider::class);
        $assignments->registerAssignees(new AssigneeDefinition(User::storedType(), UserAssigneeProvider::class));

        $actors->registerVisibility(User::class, UserVisibility::class);
    }

    /**
     * Whether the configuration names an owner email; a blank value, as a fresh install's .env holds, names none.
     *
     * @phpstan-assert-if-true non-empty-string $email
     */
    private function isEmailText(mixed $email): bool
    {
        return is_string($email) && $email !== '';
    }
}
