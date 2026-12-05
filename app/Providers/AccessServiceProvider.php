<?php

declare(strict_types=1);

namespace App\Providers;

use App\Access\AccessSettings;
use App\Access\Actions\CreateNewUser;
use App\Access\Actions\ResetUserPassword;
use App\Access\AdmittedRecipients;
use App\Access\Contracts\AuthorizerProviderRegistry;
use App\Access\Contracts\JournalAdmission as JournalAdmissionContract;
use App\Access\Contracts\PolicyCatalogue;
use App\Access\Dtos\PolicyDefinition;
use App\Access\InboxEligibility;
use App\Access\InboxMemberRoutes;
use App\Access\JournalAdmission;
use App\Access\Models\Passkey;
use App\Access\Models\User;
use App\Access\OwnerAuthorizerProvider;
use App\Access\Policies\UserAccountPolicy;
use App\Access\PresentUserCounter;
use App\Access\UserActivity;
use App\Access\UserActors;
use App\Access\UserAssignees;
use App\Access\UserLabels;
use App\Access\UserVisibility;
use App\Actors\Contracts\ActiveActorCounterRegistry;
use App\Actors\Contracts\ActorProviderRegistration;
use App\Agents\Enums\AccessType;
use App\Assignments\ActivityDefinition;
use App\Assignments\AssigneeDefinition;
use App\Assignments\Contracts\AssignmentRegistration;
use App\Http\Responses\SignOutResponse;
use App\Inboxes\Contracts\InboxEligibility as InboxEligibilityContract;
use App\Inboxes\Contracts\InboxMemberRoutes as InboxMemberRoutesContract;
use App\Messages\Contracts\AdmittedRecipients as AdmittedRecipientsContract;
use App\Support\Reflection\Contracts\TypeReflections;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\LogoutResponse;
use Laravel\Fortify\Fortify;
use Laravel\Passkeys\Passkeys;

class AccessServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(JournalAdmissionContract::class, JournalAdmission::class);
        $this->app->bind(AdmittedRecipientsContract::class, AdmittedRecipients::class);
        $this->app->bind(InboxEligibilityContract::class, InboxEligibility::class);
        $this->app->singleton(InboxMemberRoutesContract::class, InboxMemberRoutes::class);
        $this->app->bind(LogoutResponse::class, SignOutResponse::class);

        // The owner's row is read on the first use of the settings, never while a service that holds them is built.
        $this->app->scoped(AccessSettings::class, $this->lazyAccessSettings(...));

        $this->app->scoped(UserAssignees::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(
        ActorProviderRegistration $actors,
        ActiveActorCounterRegistry $presentActors,
        AuthorizerProviderRegistry $authorizers,
        AssignmentRegistration $assignments,
        PolicyCatalogue $policies,
    ): void {
        $this->registerUserProviders($actors, $presentActors, $authorizers, $assignments, $policies);
        $this->configureActions();
        $this->configureRateLimiting();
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
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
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

        return User::resolveOwnerIdFor($email);
    }

    private function lazyAccessSettings(): AccessSettings
    {
        return $this->app->make(TypeReflections::class)
            ->of(AccessSettings::class)
            ->newLazyGhost($this->initializeAccessSettings(...));
    }

    private function initializeAccessSettings(AccessSettings $settings): void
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
        AuthorizerProviderRegistry $authorizers,
        AssignmentRegistration $assignments,
        PolicyCatalogue $policies,
    ): void {
        $actors->register(User::class, UserActors::class);
        $assignments->registerAssignees(new AssigneeDefinition(User::storedType(), UserAssignees::class));
        $assignments->registerActivity(new ActivityDefinition(User::storedType(), UserActivity::class));
        $policies->register('Core', new PolicyDefinition(UserAccountPolicy::class, [AccessType::Edit]));
        $authorizers->register(User::class, OwnerAuthorizerProvider::class);
        $actors->registerLabels(User::class, UserLabels::class);
        $actors->registerVisibility(User::class, UserVisibility::class);
        $presentActors->register(PresentUserCounter::class);
    }
}
