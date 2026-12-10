<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Attributes;

use App\Deprecated\Actors\Contracts\CurrentActor;
use App\Deprecated\Http\ChildPages\PanelDeclarationContext;
use App\Deprecated\Http\Contracts\LivePageData;
use App\Deprecated\Http\Contracts\LiveSubject;
use App\Deprecated\Http\Contracts\LiveValueMarker;
use App\Deprecated\Http\Contracts\ScrollPageResolver;
use App\Deprecated\Http\DelayedResolver;
use App\Deprecated\Http\Dtos\LiveListenerList;
use App\Deprecated\Http\Dtos\PageEntry;
use App\Deprecated\Http\Pages\Attributes\Exceptions\ResolverRefused;
use App\Deprecated\Http\Pages\PageDataResolver;
use App\Deprecated\Http\Responses\ScrolledList;
use App\Deprecated\Http\Responses\SelectedLiveValue;
use App\Deprecated\Projects\CurrentProject;
use App\Engine\Reflection\Reflector;
use App\Deprecated\Support\Resolver\Attributes\Resolver as ResolverBase;
use App\Deprecated\Support\Resolver\RecordPage;
use App\Deprecated\Support\Resolver\ResolverContext;
use App\Deprecated\Support\Resolver\ResolverContextStack;
use Attribute;
use Closure;
use Illuminate\Container\Container;
use Illuminate\Http\Request;
use Inertia\AlwaysProp;
use Inertia\DeferProp;
use Inertia\Inertia;
use Inertia\LiveProp;
use Inertia\MergeProp;
use Inertia\OnceProp;
use Inertia\OptionalProp;
use Inertia\ScrollProp;
use Inertia\SupportsLiveUpdates;
use PhpOption\None;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\InjectsPropertyValue;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Optional;
use Spatie\LaravelData\Support\Creation\CreationContext;
use Spatie\LaravelData\Support\DataProperty;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\LaravelData\Support\Lazy\InertiaDeferred;
use Spatie\LaravelData\Support\Lazy\InertiaLazy;

/**
 * Fills a page's data property with what its page data resolver resolves, cast to the property's type. A lazy or
 * Inertia type reads it in a closure only when sent, making its context, resolver and live listeners only then; a
 * typed LiveProp is read again on the events in `invalidatedBy`.
 *
 * @extends ResolverBase<mixed>
 *
 * @deprecated
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final class DataResolver extends ResolverBase implements InjectsPropertyValue
{
    /**
     * The Inertia props a property can be typed with; each takes the callable that works out its value first. The
     * TypeScript types leave them out, as they leave out Spatie's lazies, so a page's type shows only the value.
     */
    public const array VALUE_TYPES = [
        ScrollProp::class,
        OptionalProp::class,
        DeferProp::class,
        OnceProp::class,
        MergeProp::class,
        AlwaysProp::class,
        LiveProp::class,
    ];

    /**
     * The group a deferred prop loads in when it names none.
     */
    public const string DEFAULT_DEFER_GROUP = 'default';

    /**
     * @param  class-string<PageDataResolver<mixed>>  $resolver
     * @param  list<class-string|LivePageData>  $invalidatedBy  what makes a live property read again
     * @param  class-string<LiveSubject>|null  $subjectRequest  the request that names the subject the prop follows
     */
    public function __construct(
        public readonly string $resolver,
        public readonly array $invalidatedBy = [],
        public readonly string|null $scrollIdentity = null,
        public readonly string|null $deferGroup = null,
        public readonly string|null $subjectRequest = null,
    ) {}

    /**
     * @param  array<array-key, mixed>  $properties
     * @param  CreationContext<Data>  $creationContext
     */
    public function resolve(
        DataProperty|null $property = null,
        mixed $payload = null,
        array $properties = [],
        CreationContext|null $creationContext = null,
    ): mixed {
        if ($property === null) {
            return parent::resolve();
        }

        $reader = $this->delayedResolver();
        $lazyType = $property->type->lazyType;

        if ($lazyType !== null) {
            return $this->lazyOf($lazyType, $reader);
        }

        return $this->resolvedProperty($property, $reader);
    }

    public function shouldBeReplacedWhenPresentInPayload(): bool
    {
        return false;
    }

    protected function resolveValue(): mixed
    {
        return $this->delayedResolver()->resolve();
    }

    /**
     * The prop's resolver, made in its context the first time it is read.
     */
    private function delayedResolver(): DelayedResolver
    {
        $contexts = Container::getInstance()->make(ResolverContextStack::class);

        return DelayedResolver::of($this->resolver, $this->contextFactory(), $contexts);
    }

    /**
     * The factory of the context the prop reads in: the panel's being declared now, or else the page's.
     *
     * @return Closure(): ResolverContext
     */
    private function contextFactory(): Closure
    {
        $declarations = Container::getInstance()->make(PanelDeclarationContext::class);

        return $declarations->current() ?? $this->pageContext(...);
    }

    /**
     * The page request as the prop's resolvers read it: the project selected, the page of records asked for, and who
     * is signed in.
     */
    private function pageContext(): ResolverContext
    {
        $container = Container::getInstance();
        $selection = $container->make(CurrentProject::class)->selection();
        $request = $container->make(Request::class);
        $entry = new PageEntry($selection, RecordPage::fromRequest($request));

        return ResolverContext::signedIn($container->make(CurrentActor::class), ['page' => $entry]);
    }

    /**
     * What the resolver resolves, read when the prop is sent; a lazy prop is already named in the page, so a value
     * that is not there is sent as null.
     */
    private function readOrNull(DelayedResolver $reader): mixed
    {
        $value = $reader->resolve();

        if ($this->isOptional($value)) {
            return null;
        }

        return $value;
    }

    /**
     * The read of a lazy prop, made when the prop is sent.
     *
     * @return Closure(): mixed
     */
    private function readOrNullOf(DelayedResolver $reader): Closure
    {
        return fn (): mixed => $this->readOrNull($reader);
    }

    /**
     * The Spatie lazy of the type the property declares, which makes the resolver only when the prop is sent.
     *
     * @param  class-string  $lazyType
     */
    private function lazyOf(string $lazyType, DelayedResolver $reader): mixed
    {
        return match ($lazyType) {
            ClosureLazy::class => Lazy::closure($this->readOrNullOf($reader)),
            InertiaLazy::class => Lazy::inertia($this->readOrNullOf($reader)),
            InertiaDeferred::class => Lazy::inertiaDeferred($this->readOrNullOf($reader)),
            default => $reader->resolve(),
        };
    }

    private function resolvedProperty(DataProperty $property, DelayedResolver $reader): mixed
    {
        $valueType = $this->declaredValueType($property);

        if ($valueType === null) {
            return $reader->resolve();
        }

        if ($valueType === ScrollProp::class) {
            return $this->scrolled($property, $reader);
        }

        return $this->inertiaValueOf($valueType, $reader);
    }

    /**
     * The native prop of the declared type over a read made only when Inertia selects it.
     *
     * @param  class-string  $valueType
     */
    private function inertiaValueOf(string $valueType, DelayedResolver $reader): mixed
    {
        return match ($valueType) {
            LiveProp::class => new SelectedLiveValue(fn (): mixed => $this->selectedLive($reader)),
            OptionalProp::class => $this->markedLive(Inertia::optional($reader->resolve(...)), $reader),
            DeferProp::class => $this->deferredOn($reader),
            default => $this->markedLive(new $valueType($reader->resolve(...)), $reader),
        };
    }

    /**
     * The live prop as Inertia selects it: the native live prop on the viewer's listeners, or the plain value for a
     * guest or while the prop follows no subject.
     */
    private function selectedLive(DelayedResolver $reader): mixed
    {
        $events = $this->liveEvents($reader);

        if ($events === []) {
            return $reader->resolve();
        }

        return $this->marker()->on($reader->resolve(...), $events);
    }

    /**
     * A deferred prop in its group, live on the viewer's listeners when there are any; a guest keeps its rescue with
     * no channel.
     */
    private function deferredOn(DelayedResolver $reader): DeferProp
    {
        $deferred = Inertia::defer($reader->resolve(...), $this->deferGroup(), rescue: true);

        return $this->listeners($reader)
            ->map(fn (LiveListenerList $list): DeferProp => $list->mark($deferred))
            ->getOrElse($deferred);
    }

    /**
     * The prop marked live on its events when it has any and can be live; as it is otherwise.
     */
    private function markedLive(object $value, DelayedResolver $reader): object
    {
        if (! $this->canBeLive($value)) {
            return $value;
        }

        return $this->listeners($reader)
            ->map(fn (LiveListenerList $list): SupportsLiveUpdates => $list->mark($value))
            ->getOrElse($value);
    }

    /**
     * The viewer's listeners for the prop's events; none for a guest or a prop with no events.
     *
     * @return Option<LiveListenerList>
     */
    private function listeners(DelayedResolver $reader): Option
    {
        if ($this->invalidatedBy === []) {
            return None::create();
        }

        $events = $this->liveEvents($reader);

        if ($events === []) {
            return None::create();
        }

        return $this->marker()->listenersOn($events);
    }

    /**
     * The prop as one page of a list Inertia's infinite scroll grows, its items and place given by its resolver, made
     * only when the value is selected; deferred in its group when the property also names DeferProp.
     *
     * @return ScrollProp<mixed>
     */
    private function scrolled(DataProperty $property, DelayedResolver $reader): ScrollProp
    {
        if (! Reflector::extendsType($this->resolver, ScrollPageResolver::class)) {
            throw ResolverRefused::notScrolled($this->resolver);
        }

        /** @var class-string<ScrollPageResolver<mixed>> $class extendsType has just checked it */
        $class = $this->resolver;
        $scroll = ScrolledList::delayed($class, $reader, $this->scrollIdentity);

        if (! $this->declares($property, DeferProp::class)) {
            return $scroll;
        }

        return $scroll->defer($this->deferGroup());
    }

    /**
     * The events the prop is read again on: for a prop that follows one subject, its page data of that subject; none
     * while it follows no subject, so the prop is read once.
     *
     * @return list<class-string|LivePageData|string>
     */
    private function liveEvents(DelayedResolver $reader): array
    {
        if (! $this->followsSubject()) {
            return $this->invalidatedBy;
        }

        $subject = $this->subject($reader);

        if ($subject === null) {
            return [];
        }

        return array_map(
            fn (string|LivePageData $event): string => $this->eventOfSubject($event, $subject),
            $this->invalidatedBy,
        );
    }

    /**
     * The subject the prop follows now: named by its subject request when it has one, or else by its resolver.
     */
    private function subject(DelayedResolver $reader): string|null
    {
        if ($this->subjectRequest !== null) {
            return Container::getInstance()->make($this->subjectRequest)->liveSubject();
        }

        return $reader->run($this->subjectOf(...));
    }

    private function subjectOf(object $reader): string|null
    {
        if (! $this->isLiveSubject($reader)) {
            return null;
        }

        return $reader->liveSubject();
    }

    /**
     * Whether the prop follows one subject: one that follows none has no event to listen for, and Inertia refuses a
     * live prop without one, so its plain value is sent instead.
     */
    private function followsSubject(): bool
    {
        return $this->subjectRequest !== null || Reflector::extendsType($this->resolver, LiveSubject::class);
    }

    /**
     * @param  class-string|LivePageData  $event
     * @return class-string|string
     */
    private function eventOfSubject(string|LivePageData $event, string $subject): string
    {
        if ($this->isLivePageData($event)) {
            return $event->eventNameFor($subject);
        }

        return $event;
    }

    private function deferGroup(): string
    {
        return $this->deferGroup ?? self::DEFAULT_DEFER_GROUP;
    }

    private function marker(): LiveValueMarker
    {
        return Container::getInstance()->make(LiveValueMarker::class);
    }

    /**
     * The Inertia prop type the property's type names, if it names one.
     *
     * @return class-string<OptionalProp|DeferProp|OnceProp|MergeProp|AlwaysProp|LiveProp|ScrollProp<mixed>>|null
     */
    private function declaredValueType(DataProperty $property): string|null
    {
        $declared = array_keys($property->type->getAcceptedTypes());

        return array_find(self::VALUE_TYPES, fn (string $type): bool => in_array($type, $declared, true));
    }

    /**
     * Whether the property's type names this type among its others.
     *
     * @param  class-string  $type
     */
    private function declares(DataProperty $property, string $type): bool
    {
        return array_key_exists($type, $property->type->getAcceptedTypes());
    }

    /**
     * @phpstan-assert-if-true Optional $value
     */
    private function isOptional(mixed $value): bool
    {
        return $value instanceof Optional;
    }

    /**
     * @phpstan-assert-if-true LiveSubject $reader
     */
    private function isLiveSubject(object $reader): bool
    {
        return $reader instanceof LiveSubject;
    }

    /**
     * @phpstan-assert-if-true LivePageData $event
     */
    private function isLivePageData(string|LivePageData $event): bool
    {
        return $event instanceof LivePageData;
    }

    /**
     * @phpstan-assert-if-true SupportsLiveUpdates $value
     */
    private function canBeLive(object $value): bool
    {
        return $this->invalidatedBy !== [] && $value instanceof SupportsLiveUpdates;
    }
}
