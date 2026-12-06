<?php

declare(strict_types=1);

namespace App\Http\Pages\Attributes;

use App\Http\Contracts\LivePageProps;
use App\Http\Contracts\LiveSubject;
use App\Http\Contracts\ScrollPages;
use App\Http\Enums\PageData;
use App\Http\Pages\Attributes\Exceptions\ResolverRefused;
use App\Http\Pages\Props\DeepMergeValue;
use App\Http\Pages\Resolver as PropertyResolver;
use App\Http\Pages\ScrollPageProp;
use App\Support\Reflection\Reflector;
use Attribute;
use Illuminate\Container\Container;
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
 * Fills a data property with what its resolver resolves, cast to the property's type. A property typed with a lazy or
 * Inertia type gets it over a closure read only when sent; one typed LiveProp is read again on the events in `live`.
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final readonly class Resolver implements InjectsPropertyValue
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
        DeepMergeValue::class,
        MergeProp::class,
        AlwaysProp::class,
        LiveProp::class,
    ];

    /**
     * @param  class-string<PropertyResolver<mixed>>  $resolver
     * @param  list<class-string|PageData>  $live  the events, or the page data, a live property is read again on
     */
    public function __construct(
        public string $resolver,
        public array $live = [],
        public string|null $scrollIdentity = null,
    ) {}

    /**
     * @param  array<array-key, mixed>  $properties
     * @param  CreationContext<Data>  $creationContext
     */
    public function resolve(
        DataProperty $dataProperty,
        mixed $payload,
        array $properties,
        CreationContext $creationContext,
    ): mixed {
        $lazyType = $dataProperty->type->lazyType;

        if ($lazyType !== null) {
            return $this->lazyOf($lazyType);
        }

        $valueType = $this->declaredValueType($dataProperty);

        if ($valueType === null) {
            return $this->read();
        }

        if ($valueType === ScrollProp::class && $this->declares($dataProperty, DeferProp::class)) {
            return $this->scrolled()->defer();
        }

        return $this->inertiaValueOf($valueType);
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

    private function read(): mixed
    {
        $resolver = Container::getInstance()->make($this->resolver);

        return $resolver->resolve();
    }

    /**
     * What the resolver resolves, read when the prop is sent; a lazy prop is already named in the page, so a value
     * that is not there is sent as null.
     */
    private function readOrNull(): mixed
    {
        $value = $this->read();

        if ($value instanceof Optional) {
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
        $live = Container::getInstance()->make(LivePageProps::class);

        $events = $this->liveEvents();

        if ($valueType === LiveProp::class && $events === []) {
            return $this->read();
        }

        if ($valueType === LiveProp::class) {
            return $live->on($this->read(...), $events);
        }

        if ($valueType === ScrollProp::class) {
            return $this->scrolled();
        }

        $inertiaValue = new $valueType($this->read(...));

        if ($events === [] || ! $inertiaValue instanceof SupportsLiveUpdates) {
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
        $resolver = Container::getInstance()->make($this->resolver);

        if (! $resolver instanceof ScrollPages) {
            throw ResolverRefused::notScrolled($this->resolver);
        }

        if ($this->scrollIdentity !== null) {
            return ScrollPageProp::make($resolver, $this->scrollIdentity);
        }

        return new ScrollProp($resolver->resolve(...), $resolver->itemsField(), $resolver->pagesAround(...));
    }

    /**
     * The events the prop is read again on: for a resolver that follows one subject, its page data of that subject;
     * none while it follows no subject, so the prop is read once.
     *
     * @return list<class-string|PageData|string>
     */
    private function liveEvents(): array
    {
        if (! Reflector::extendsType($this->resolver, LiveSubject::class)) {
            return $this->live;
        }

        $resolver = Container::getInstance()->make($this->resolver);
        $subject = $resolver->liveSubject();

        if ($subject === null) {
            return [];
        }

        return array_map(fn (string|PageData $event) => $this->eventOfSubject($event, $subject), $this->live);
    }

    /**
     * @param  class-string|PageData  $event
     * @return class-string|string
     */
    private function eventOfSubject(string|PageData $event, string $subject): string
    {
        if ($event instanceof PageData) {
            return $event->eventNameFor($subject);
        }

        return $event;
    }
}
