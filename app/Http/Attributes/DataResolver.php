<?php

declare(strict_types=1);

namespace App\Http\Attributes;

use App\Actors\Contracts\CurrentActor;
use App\Http\ChildPages\PanelDeclarationContext;
use App\Http\Contracts\LivePageData;
use App\Http\Contracts\LiveSubject;
use App\Http\Contracts\LiveValueMarker;
use App\Http\Contracts\ScrollPageResolver;
use App\Http\Dtos\LiveListenerList;
use App\Http\Dtos\PageEntry;
use App\Http\Pages\Attributes\Exceptions\ResolverRefused;
use App\Http\Pages\PageDataResolver;
use App\Http\ReadOnce;
use App\Http\Responses\ScrolledList;
use App\Http\Responses\SelectedLiveProp;
use App\Projects\CurrentProject;
use App\Support\Reflection\Reflector;
use App\Support\Resolver\Attributes\Resolver as ResolverBase;
use App\Support\Resolver\Contracts\Resolver as ResolverContract;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverContextStack;
use App\Support\Resolver\ResolverFactory;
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
 * Fills a page's data property with what its page data resolver resolves, cast to the property's type. A property
 * typed with a lazy or Inertia type gets it over a closure read only when sent: its context, its resolver and its live
 * listeners are made only then. One typed LiveProp is read again on the events in `invalidatedBy`. Outside a page it
 * resolves what its page data resolver resolves.
 *
 * @extends ResolverBase<mixed>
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

        $within = $this->withinReader($this->contextFactory());
        $lazyType = $property->type->lazyType;

        if ($lazyType !== null) {
            return $this->lazyOf($lazyType, $within);
        }

        return $this->resolvedProperty($property, $within);
    }

    public function shouldBeReplacedWhenPresentInPayload(): bool
    {
        return false;
    }

    protected function resolveValue(): mixed
    {
        return $this->read($this->withinReader($this->contextFactory()));
    }

    /**
     * Runs an operation on the prop's resolver inside its context: the context and the resolver are each made once, the
     * first time an operation runs, so a value Inertia never selects makes neither.
     *
     * @param  Closure(): ResolverContext  $makeContext
     * @return Closure(Closure(ResolverContract<mixed>): mixed): mixed
     */
    private function withinReader(Closure $makeContext): Closure
    {
        $class = $this->resolver;
        $context = new ReadOnce($makeContext);
        $reader = new ReadOnce(fn (): object => ResolverFactory::build($class, $context()));

        return function (Closure $operation) use ($context, $reader): mixed {
            $contexts = Container::getInstance()->make(ResolverContextStack::class);

            return $contexts->within($context(), fn (): mixed => $operation($reader()));
        };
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
     * @param  Closure(Closure(ResolverContract<mixed>): mixed): mixed  $within
     */
    private function read(Closure $within): mixed
    {
        return $within(fn (ResolverContract $reader): mixed => $reader->resolve());
    }

    /**
     * What the resolver resolves, read when the prop is sent; a lazy prop is already named in the page, so a value
     * that is not there is sent as null.
     *
     * @param  Closure(Closure(ResolverContract<mixed>): mixed): mixed  $within
     */
    private function readOrNull(Closure $within): mixed
    {
        $value = $this->read($within);

        if ($this->isOptional($value)) {
            return null;
        }

        return $value;
    }

    /**
     * The Spatie lazy of the type the property declares, which makes the resolver only when the prop is sent.
     *
     * @param  class-string  $lazyType
     * @param  Closure(Closure(ResolverContract<mixed>): mixed): mixed  $within
     */
    private function lazyOf(string $lazyType, Closure $within): mixed
    {
        $readOrNull = fn (): mixed => $this->readOrNull($within);

        return match ($lazyType) {
            ClosureLazy::class => Lazy::closure($readOrNull),
            InertiaLazy::class => Lazy::inertia($readOrNull),
            InertiaDeferred::class => Lazy::inertiaDeferred($readOrNull),
            default => $this->read($within),
        };
    }

    /**
     * @param  Closure(Closure(ResolverContract<mixed>): mixed): mixed  $within
     */
    private function resolvedProperty(DataProperty $property, Closure $within): mixed
    {
        $valueType = $this->declaredValueType($property);

        if ($valueType === null) {
            return $this->read($within);
        }

        if ($valueType === ScrollProp::class) {
            return $this->scrolled($property, $within);
        }

        return $this->inertiaValueOf($valueType, $within);
    }

    /**
     * The native prop of the declared type over a read made only when Inertia selects it.
     *
     * @param  class-string  $valueType
     * @param  Closure(Closure(ResolverContract<mixed>): mixed): mixed  $within
     */
    private function inertiaValueOf(string $valueType, Closure $within): mixed
    {
        $read = fn (): mixed => $this->read($within);

        return match ($valueType) {
            LiveProp::class => new SelectedLiveProp(fn (): mixed => $this->selectedLive($read, $within)),
            OptionalProp::class => $this->markedLive(Inertia::optional($read), $within),
            DeferProp::class => $this->deferredOn($read, $this->deferGroup(), $this->listeners($within)),
            default => $this->markedLive(new $valueType($read), $within),
        };
    }

    /**
     * The live prop as Inertia selects it: the native live prop on the viewer's listeners, or the plain value for a
     * guest or while the prop follows no subject.
     *
     * @param  Closure(): mixed  $read
     * @param  Closure(Closure(ResolverContract<mixed>): mixed): mixed  $within
     */
    private function selectedLive(Closure $read, Closure $within): mixed
    {
        $events = $this->liveEvents($within);

        if ($events === []) {
            return $read();
        }

        return $this->marker()->on($read, $events);
    }

    /**
     * A deferred prop in its group, live on the viewer's listeners when there are any; a guest keeps its rescue with
     * no channel.
     *
     * @param  Closure(): mixed  $read
     * @param  Option<LiveListenerList>  $listeners
     */
    private function deferredOn(Closure $read, string $group, Option $listeners): DeferProp
    {
        $prop = Inertia::defer($read, $group, rescue: true);

        return $listeners->map(fn (LiveListenerList $list): DeferProp => $list->mark($prop))->getOrElse($prop);
    }

    /**
     * The prop marked live on its events when it has any and can be live; as it is otherwise.
     *
     * @param  Closure(Closure(ResolverContract<mixed>): mixed): mixed  $within
     */
    private function markedLive(object $prop, Closure $within): object
    {
        if (! $this->canBeLive($prop)) {
            return $prop;
        }

        return $this->listeners($within)
            ->map(fn (LiveListenerList $list): SupportsLiveUpdates => $list->mark($prop))
            ->getOrElse($prop);
    }

    /**
     * The viewer's listeners for the prop's events; none for a guest or a prop with no events.
     *
     * @param  Closure(Closure(ResolverContract<mixed>): mixed): mixed  $within
     * @return Option<LiveListenerList>
     */
    private function listeners(Closure $within): Option
    {
        if ($this->invalidatedBy === []) {
            return None::create();
        }

        $events = $this->liveEvents($within);

        if ($events === []) {
            return None::create();
        }

        return $this->marker()->listenersOn($events);
    }

    /**
     * The prop as one page of a list Inertia's infinite scroll grows, its items and place given by its resolver, made
     * only when the value is selected; deferred in its group when the property also names DeferProp.
     *
     * @param  Closure(Closure(ResolverContract<mixed>): mixed): mixed  $within
     * @return ScrollProp<mixed>
     */
    private function scrolled(DataProperty $property, Closure $within): ScrollProp
    {
        if (! Reflector::extendsType($this->resolver, ScrollPageResolver::class)) {
            throw ResolverRefused::notScrolled($this->resolver);
        }

        /** @var class-string<ScrollPageResolver<mixed>> $class extendsType has just checked it */
        $class = $this->resolver;
        $prop = ScrolledList::delayed($class, $within, $this->scrollIdentity);

        if (! $this->declares($property, DeferProp::class)) {
            return $prop;
        }

        return $prop->defer($this->deferGroup());
    }

    /**
     * The events the prop is read again on: for a prop that follows one subject, its page data of that subject; none
     * while it follows no subject, so the prop is read once.
     *
     * @param  Closure(Closure(ResolverContract<mixed>): mixed): mixed  $within
     * @return list<class-string|LivePageData|string>
     */
    private function liveEvents(Closure $within): array
    {
        if (! $this->followsSubject()) {
            return $this->invalidatedBy;
        }

        $subject = $this->subject($within);

        if ($subject === null) {
            return [];
        }

        return array_map(fn (string|LivePageData $event): string => $this->eventOfSubject($event, $subject), $this->invalidatedBy);
    }

    /**
     * The subject the prop follows now: named by its subject request when it has one, or else by its resolver.
     *
     * @param  Closure(Closure(ResolverContract<mixed>): mixed): mixed  $within
     */
    private function subject(Closure $within): string|null
    {
        if ($this->subjectRequest !== null) {
            return Container::getInstance()->make($this->subjectRequest)->liveSubject();
        }

        return $within(fn (ResolverContract $reader): string|null => $this->subjectOf($reader));
    }

    /**
     * @param  ResolverContract<mixed>  $reader
     */
    private function subjectOf(ResolverContract $reader): string|null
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
     * @param  ResolverContract<mixed>  $reader
     *
     * @phpstan-assert-if-true LiveSubject $reader
     */
    private function isLiveSubject(ResolverContract $reader): bool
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
     * @phpstan-assert-if-true SupportsLiveUpdates $prop
     */
    private function canBeLive(object $prop): bool
    {
        return $this->invalidatedBy !== [] && $prop instanceof SupportsLiveUpdates;
    }
}
