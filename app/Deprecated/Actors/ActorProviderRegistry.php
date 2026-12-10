<?php

declare(strict_types=1);

namespace App\Deprecated\Actors;

use App\Deprecated\Access\Contracts\AuthoritySource;
use App\Deprecated\Actors\Contracts\Actor;
use App\Deprecated\Actors\Contracts\ActorProvider;
use App\Deprecated\Actors\Contracts\ActorProviderRegistration;
use App\Deprecated\Actors\Contracts\ActorSource;
use App\Deprecated\Actors\Contracts\ActorTypeRegistry;
use App\Deprecated\Actors\Contracts\ActorVisibility;
use App\Deprecated\Actors\Contracts\ActorVisibilityProvider;
use App\Deprecated\Actors\Contracts\CurrentActor;
use App\Deprecated\Actors\Contracts\RecipientActor;
use App\Deprecated\Actors\Contracts\StoredActor;
use App\Deprecated\Actors\Exceptions\ActorProviderMissing;
use App\Deprecated\Actors\Exceptions\ActorProviderRepeated;
use App\Deprecated\Actors\Exceptions\ActorUnavailable;
use App\Deprecated\Actors\Exceptions\CrossOwnerReadRefused;
use App\Deprecated\States\Contracts\Work\ActorStackSessionProvider;
use App\Deprecated\States\Contracts\Work\ActorStackSessionReader;
use App\Engine\Reflection\Reflector;
use App\Deprecated\Support\Registry;
use Closure;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use PhpOption\None;
use PhpOption\Option;
use App\Deprecated\Actors\ActorReference;

/**
 * The actor provider of each actor type, registered once at boot; a provider is built per call, from the asking
 * request's container, so nothing found outlives the request.
 *
 * @deprecated
 */
final class ActorProviderRegistry implements
    ActorProviderRegistration,
    ActorSource,
    ActorStackSessionReader,
    ActorTypeRegistry,
    ActorVisibility
{
    /**
     * @var array<string, class-string<StoredActor>>
     */
    private array $actorClasses = [];

    /**
     * @var Registry<class-string<ActorProvider>>
     */
    private readonly Registry $providers;

    /**
     * @var Registry<class-string<ActorVisibilityProvider>>
     */
    private readonly Registry $visibilityProviders;

    /**
     * @var Registry<class-string<ActorStackSessionProvider>>
     */
    private readonly Registry $stackSessionProviders;

    public function __construct()
    {
        $this->providers = Registry::once(ActorProviderMissing::forType(...), ActorProviderRepeated::forType(...));

        $this->visibilityProviders = Registry::once(
            CrossOwnerReadRefused::forActor(...),
            ActorProviderRepeated::forType(...),
        );

        $this->stackSessionProviders = Registry::once(
            ActorProviderMissing::forType(...),
            ActorProviderRepeated::forType(...),
        );
    }

    /**
     * @param  class-string<StoredActor>  $actorClass
     * @param  class-string<ActorProvider>  $class
     */
    public function register(string $actorClass, string $class): void
    {
        $type = $actorClass::storedType();
        $this->providers->put($type, $class);
        $this->actorClasses[$type] = $actorClass;
    }

    public function types(): array
    {
        $types = array_keys($this->actorClasses);

        return array_map(strval(...), $types);
    }

    public function requestTypes(): array
    {
        $actorClasses = array_filter(
            $this->actorClasses,
            fn (string $actorClass) => Reflector::of($actorClass)->implements(RecipientActor::class),
        );

        $types = array_keys($actorClasses);

        return array_map(strval(...), $types);
    }

    public function classOf(string $type): Option
    {
        return Option::fromValue($this->actorClasses[$type] ?? null);
    }

    /**
     * @param  class-string<StoredActor>  $actorClass
     * @param  class-string<ActorVisibilityProvider>  $class
     */
    public function registerVisibility(string $actorClass, string $class): void
    {
        $this->visibilityProviders->put($actorClass::storedType(), $class);
    }

    /**
     * With nobody acting the owner scope refuses the read itself; a type with no provider keeps its own rows.
     *
     * @param  Builder<covariant Model>  $query
     * @param  class-string<Scope<Model>>  $ownerScope
     */
    public function ownedRead(Builder $query, string $ownerScope): void
    {
        $actors = $this->currentActors();

        if (! $actors->hasActor()) {
            return;
        }

        $type = $actors->actor()->actorType();

        foreach ($this->visibilityOf($type) as $provider) {
            $provider->ownedRead($query, $ownerScope);
        }
    }

    /**
     * A type with no provider may not read across owners.
     *
     * @param  Builder<covariant Model>  $query
     * @param  class-string<Scope<Model>>  $scope
     *
     * @throws CrossOwnerReadRefused
     */
    public function readAcrossOwners(Builder $query, string $scope): void
    {
        $this->currentVisibility()->readAcrossOwners($query, $scope);
    }

    public function canReadAcrossOwners(): bool
    {
        return $this->currentVisibility()->canReadAcrossOwners();
    }

    /**
     * With nobody acting the caller's own narrowing applies, which asks its own context; a type with no provider finds
     * nothing.
     *
     * @param  Builder<covariant Model>  $query
     * @param  Closure(Builder<covariant Model>): void  $scope
     */
    public function ownedRecords(Builder $query, Closure $scope): void
    {
        $actors = $this->currentActors();

        if (! $actors->hasActor()) {
            $scope($query);

            return;
        }

        $actor = $actors->actor();
        $this->scopeForActor($actor, $query, $scope);
    }

    /**
     * @param  class-string<StoredActor>  $actorClass
     * @param  class-string<ActorStackSessionProvider>  $class
     */
    public function registerStackSessions(string $actorClass, string $class): void
    {
        $this->stackSessionProviders->put($actorClass::storedType(), $class);
    }

    /**
     * With nobody acting, or a type that works on no stack, there is nothing to admit.
     *
     * @return list<string>
     */
    public function sessionsAllowedToStart(): array
    {
        $actors = $this->currentActors();

        if (! $actors->hasActor()) {
            return [];
        }

        $sessions = $this->stackSessionsOf($actors->actor()->actorType())
            ->map(fn (ActorStackSessionProvider $provider) => $provider->sessionsAllowedToStart())
            ->getOrElse([]);

        sort($sessions);

        return $sessions;
    }

    public function sessionsOf(ActorReference $actor): array
    {
        return $this->stackSessionsOf($actor->type)
            ->map(fn (ActorStackSessionProvider $provider) => $provider->sessionsOf($actor))
            ->getOrElse([]);
    }

    public function get(ActorReference $identity): Actor
    {
        $providerClass = $this->providers->find($identity->type)
            ->getOrThrow(ActorUnavailable::forIdentity($identity));

        return Container::getInstance()->make($providerClass)->actor($identity);
    }

    /**
     * The authority another actor holds when it is asked about, from the provider of its type; none for a type
     * without one.
     *
     * @return Option<AuthoritySource>
     */
    public function authorityOf(Actor $actor): Option
    {
        $providerClass = $this->providers->find($actor->actorType());

        if ($providerClass->isEmpty()) {
            return None::create();
        }

        return Container::getInstance()->make($providerClass->get())->authority($actor);
    }

    /**
     * The stack session provider of the actor type, built for this call; a type that works on no stack has none.
     *
     * @return Option<ActorStackSessionProvider>
     */
    private function stackSessionsOf(string $type): Option
    {
        return $this->stackSessionProviders->find($type)
            ->map(fn (string $providerClass) => Container::getInstance()->make($providerClass));
    }

    /**
     * The visibility provider of the current actor's type.
     *
     * @throws CrossOwnerReadRefused when the type has none
     */
    private function currentVisibility(): ActorVisibilityProvider
    {
        $type = $this->currentActors()->actor()->actorType();

        return $this->visibilityOf($type)->getOrThrow(CrossOwnerReadRefused::forActor($type));
    }

    /**
     * The visibility provider of the actor type, built for this call; a type with no provider keeps its own rows.
     *
     * @return Option<ActorVisibilityProvider>
     */
    private function visibilityOf(string $type): Option
    {
        return $this->visibilityProviders->find($type)
            ->map(fn (string $providerClass) => Container::getInstance()->make($providerClass));
    }

    /**
     * The request's current actor, read when asked: the registry outlives a request, so it never keeps one.
     */
    private function currentActors(): CurrentActor
    {
        return Container::getInstance()->make(CurrentActor::class);
    }

    /**
     * @param  Builder<covariant Model>  $query
     * @param  Closure(Builder<covariant Model>): void  $scope
     */
    private function scopeForActor(ActorReference $actor, Builder $query, Closure $scope): void
    {
        $type = $actor->actorType();

        if (! $this->visibilityProviders->has($type)) {
            $query->whereKey([]);

            return;
        }

        $providerClass = $this->visibilityProviders->get($type);
        $provider = Container::getInstance()->make($providerClass);
        $provider->ownedRecords($query, $scope);
    }
}
