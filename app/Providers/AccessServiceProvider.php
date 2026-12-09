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
        PolicyCatalogue $policies,
        GateContract $gate,
    ): void {
        $this->registerUserProviders($actors, $assignments, $policies);
        $gate->before($this->decideByGrant(...));
        $this->configureActions();
        $this->configureRateLimiting();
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

        if ($this->hasIncompleteAccessValidation($caller, $access, $subject)) {
            return null;
        }

        $policy = $this->app->make(GateContract::class)->getPolicyFor($subject);

        if (! $this->isPolicy($policy)) {
            return null;
        }

        $decision = $this->grantDecision($caller, $policy::class, $access->get());

        // A granted access still lets the policy decide on the value the command hands it, such as linked records.
        if ($this->leavesValueToPolicy($decision, $arguments)) {
            return null;
        }

        return $decision;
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

        if ($this->hasEngineOrOwnerAccess($authority)) {
            return true;
        }

        $this->app->make(PolicyCatalogue::class)->assertGrantable($policy, $access);

        if (! $this->holdsGrant($authority->get(), $policy, $access)) {
            return false;
        }

        if (Reflector::of($policy)->hasMethod($access->ability())) {
            return null;
        }

        return true;
    }

    /**
     * Whether the authority holds the pair: an unrestricted profile holds every pair, and still meets a policy's record
     * rule after.
     *
     * @param  class-string<Policy>  $policy
     */
    private function holdsGrant(AuthoritySource $authority, string $policy, AccessType $access): bool
    {
        return $authority->isUnrestricted() || $authority->holds($policy, $access, $this->app->make(GrantRegistry::class));
    }

    /**
     * The acting actor's installed authority, or the stored authority of another actor; none when it holds none.
     *
     * @return Option<AuthoritySource>
     */
    private function authorityOf(Actor $caller): Option
    {
        $actors = Container::getInstance()->make(CurrentActor::class);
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

    private function registerUserProviders(
        ActorProviderRegistration $actors,
        AssignmentRegistration $assignments,
        PolicyCatalogue $policies,
    ): void {
        $actors->register(User::class, UserActorProvider::class);
        $assignments->registerAssignees(new AssigneeDefinition(User::storedType(), UserAssigneeProvider::class));

        $policies->register('Core', new PolicyDefinition(UserAccountPolicy::class, [
            AccessType::Edit,
            AccessType::RecordPresence,
        ]));

        $actors->registerVisibility(User::class, UserVisibility::class);
    }

    /** @phpstan-assert-if-true Policy $policy */
    private function isPolicy(mixed $policy): bool
    {
        return $policy instanceof Policy;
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

    /**
     * @param  \PhpOption\Option<*>  $access
     *
     * @phpstan-assert-if-false =\App\Actors\Contracts\Actor $caller
     * @phpstan-assert-if-false !=null $subject
     */
    private function hasIncompleteAccessValidation(mixed $caller, Option $access, mixed $subject): bool
    {
        return ! $caller instanceof Actor || $access->isEmpty() || $subject === null;
    }

    /** @param  \PhpOption\Option<*>  $authority */
    private function hasEngineOrOwnerAccess(Option $authority): bool
    {
        return Container::getInstance()->make(EngineAccess::class)->isGranted() || $authority->get()->isOwner();
    }

    /**
     * @param  array<array-key, mixed>  $arguments
     *
     * @phpstan-assert-if-true =true $decision
     */
    private function leavesValueToPolicy(bool|null $decision, array $arguments): bool
    {
        return $decision === true && count($arguments) > 1;
    }
}
