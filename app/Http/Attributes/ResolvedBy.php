<?php

declare(strict_types=1);

namespace App\Http\Attributes;

use App\Actors\Contracts\CurrentActor;
use App\Http\Contracts\LivePageData;
use App\Http\Contracts\LiveSubject;
use App\Http\Contracts\LiveValueMarker;
use App\Http\Contracts\ScrollPageResolver;
use App\Http\Dtos\PageEntry;
use App\Http\Pages\Attributes\Exceptions\ResolverRefused;
use App\Http\Pages\PageDataResolver;
use App\Http\Responses\ScrolledList;
use App\Projects\CurrentProject;
use App\Support\Reflection\Reflector;
use App\Support\Resolver\Attributes\Resolver as ResolverBase;
use App\Support\Resolver\Contracts\Resolver as ResolverContract;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverContextStack;
use App\Support\Resolver\ResolverFactory;
use Attribute;
use Illuminate\Container\Container;
use Illuminate\Http\Request;
use Inertia\AlwaysProp;
use Inertia\DeferProp;
use Inertia\LiveProp;
use Inertia\MergeProp;
use Inertia\OnceProp;
use Inertia\OptionalProp;
use Inertia\ScrollProp;
use Inertia\SupportsLiveUpdates;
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
 * typed with a lazy or Inertia type gets it over a closure read only when sent; one typed LiveProp is read again on the
 * events in `invalidatedBy`. Outside a page it resolves what its page data resolver resolves.
 *
 * @extends ResolverBase<mixed>
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final class ResolvedBy extends ResolverBase implements InjectsPropertyValue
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
     * @param  class-string<PageDataResolver<mixed>>  $resolver
     * @param  list<class-string|LivePageData>  $invalidatedBy  the events, or the page data, a live property is read again on
     */
    public function __construct(
        public readonly string $resolver,
        public readonly array $invalidatedBy = [],
        public readonly string|null $scrollIdentity = null,
    ) {
        parent::__construct();
    }

    /**
     * @param  array<array-key, mixed>  $properties
     * @param  CreationContext<Data>  $creationContext
     */
    public function resolve(
        DataProperty|null $dataProperty = null,
        mixed $payload = null,
        array $properties = [],
        CreationContext|null $creationContext = null,
    ): mixed {
        if ($dataProperty === null) {
            return parent::resolve();
        }

        $lazyType = $dataProperty->type->lazyType;

        if ($lazyType !== null) {
            return $this->lazyOf($lazyType);
        }

        return $this->resolvedProperty($dataProperty);
    }

    /**
     * The Spatie lazy of the type the property declares, which makes the resolver only when the prop is sent.
     *
     * @param  class-string  $lazyType
     */
    private function lazyOf(string $lazyType): mixed
    {
        return match ($lazyType) {
            ClosureLazy::class => Lazy::closure($this->readOrNull(...)),
            InertiaLazy::class => Lazy::inertia($this->readOrNull(...)),
            InertiaDeferred::class => Lazy::inertiaDeferred($this->readOrNull(...)),
            default => $this->read(),
        };
    }

    /**
     * The Inertia prop type the property's type names, if it names one.
     *
     * @return class-string<OptionalProp|DeferProp|OnceProp|MergeProp|AlwaysProp|LiveProp|ScrollProp<mixed>>|null
     */
    private function declaredValueType(DataProperty $dataProperty): string|null
    {
        $declared = array_keys($dataProperty->type->getAcceptedTypes());

        return array_find(self::VALUE_TYPES, fn (string $type): bool => in_array($type, $declared, true));
    }

    /**
     * Whether the property's type names this type among its others.
     *
     * @param  class-string  $type
     */
    private function declares(DataProperty $dataProperty, string $type): bool
    {
        return array_key_exists($type, $dataProperty->type->getAcceptedTypes());
    }

    protected function resolveValue(): mixed
    {
        return $this->read();
    }

    private function read(): mixed
    {
        $context = $this->pageContext();
        $contexts = Container::getInstance()->make(ResolverContextStack::class);

        return $contexts->within($context, fn (): mixed => ResolverFactory::build($this->resolver, $context)->resolve());
    }

    /**
     * The prop's resolver, built for the request that reads it: its resolvers read inside the scopes it declares, with
     * the values of this page.
     *
     * @return ResolverContract<mixed>
     */
    private function builtResolver(): ResolverContract
    {
        return ResolverFactory::build($this->resolver, $this->pageContext());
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
    private function readOrNull(): mixed
    {
        $value = $this->read();

        if ($this->isOptional($value)) {
            return null;
        }

        return $value;
    }

    public function shouldBeReplacedWhenPresentInPayload(): bool
    {
        return false;
    }

    private function inertiaValueOf(string $valueType): mixed
    {
        $live = Container::getInstance()->make(LiveValueMarker::class);

        $events = $this->liveEvents();

        if ($valueType === ScrollProp::class) {
            return $this->scrolled();
        }

        if ($this->needsSubjectEvents($events, $valueType)) {
            return $this->read();
        }

        $inertiaValue = new $valueType($this->read(...));

        if ($this->hasNoLiveUpdates($events, $inertiaValue)) {
            return $inertiaValue;
        }

        return $live->markOn($inertiaValue, $events);
    }

    /**
     * The prop as one page of a list Inertia's infinite scroll grows, its items and place given by its resolver.
     *
     * @return ScrollProp<mixed>
     */
    private function scrolled(): ScrollProp
    {
        $resolver = $this->builtResolver();

        if (! $this->isScrollPageResolver($resolver)) {
            throw ResolverRefused::notScrolled($this->resolver);
        }

        return new ScrolledList($resolver, $this->scrollIdentity);
    }

    /**
     * The events the prop is read again on: for a resolver that follows one subject, its page data of that subject;
     * none while it follows no subject, so the prop is read once.
     *
     * @return list<class-string|LivePageData|string>
     */
    private function liveEvents(): array
    {
        if (! Reflector::extendsType($this->resolver, LiveSubject::class)) {
            return $this->invalidatedBy;
        }

        $resolver = $this->builtResolver();

        if (! $this->isLiveSubject($resolver)) {
            return $this->invalidatedBy;
        }

        $subject = $resolver->liveSubject();

        if ($subject === null) {
            return [];
        }

        $events = [];

        foreach ($this->invalidatedBy as $event) {
            $events[] = $this->eventOfSubject($event, $subject);
        }

        return $events;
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

    /**
     * Whether the resolver follows one subject: while it follows none it has no event to listen for, and Inertia refuses
     * a live prop with none, so its plain value is sent instead.
     */
    private function followsSubject(): bool
    {
        return Reflector::extendsType($this->resolver, LiveSubject::class);
    }

    private function resolvedProperty(DataProperty $dataProperty): mixed
    {
        $valueType = $this->declaredValueType($dataProperty);

        if ($valueType === null) {
            return $this->read();
        }

        if ($this->isDeferredScroll($valueType, $dataProperty)) {
            return $this->scrolled()->defer();
        }

        return $this->inertiaValueOf($valueType);
    }

    /** @phpstan-assert-if-true Optional $value */
    private function isOptional(mixed $value): bool
    {
        return $value instanceof Optional;
    }

    /**
     * @param  ResolverContract<mixed>  $resolver
     *
     * @phpstan-assert-if-true ScrollPageResolver<mixed> $resolver
     */
    private function isScrollPageResolver(ResolverContract $resolver): bool
    {
        return $resolver instanceof ScrollPageResolver;
    }

    /**
     * @param  ResolverContract<mixed>  $resolver
     *
     * @phpstan-assert-if-true LiveSubject $resolver
     */
    private function isLiveSubject(ResolverContract $resolver): bool
    {
        return $resolver instanceof LiveSubject;
    }

    /**
     * @phpstan-assert-if-true LivePageData $event
     */
    private function isLivePageData(string|LivePageData $event): bool
    {
        return $event instanceof LivePageData;
    }

    /**
     * @param  array<array-key, mixed>  $events
     *
     * @phpstan-assert-if-true =array{} $events
     */
    private function needsSubjectEvents(array $events, string $valueType): bool
    {
        return $events === [] && $valueType === LiveProp::class && $this->followsSubject();
    }

    /**
     * @param  array<array-key, mixed>  $events
     *
     * @phpstan-assert-if-false !=array{} $events
     * @phpstan-assert-if-false =\Inertia\SupportsLiveUpdates $inertiaValue
     */
    private function hasNoLiveUpdates(array $events, object $inertiaValue): bool
    {
        return $events === [] || ! $inertiaValue instanceof SupportsLiveUpdates;
    }

    private function isDeferredScroll(string $valueType, DataProperty $dataProperty): bool
    {
        return $valueType === ScrollProp::class && $this->declares($dataProperty, DeferProp::class);
    }
}
