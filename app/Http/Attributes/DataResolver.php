<?php

declare(strict_types=1);

namespace App\Http\Attributes;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Data\Contracts\ScrollMetadataProvider;
use App\Http\Live\LiveGroup;
use App\Http\Live\ViewerChannel;
use App\Http\Pages\Contracts\PageResolver;
use Attribute;
use Closure;
use Illuminate\Container\Container;
use Illuminate\Contracts\Auth\Guard;
use Inertia\AlwaysProp;
use Inertia\DeferProp;
use Inertia\LiveProp;
use Inertia\OnceProp;
use Inertia\OptionalProp;
use Inertia\ProvidesScrollMetadata;
use Inertia\ScrollProp;
use Override;
use Spatie\LaravelData\Attributes\InjectsPropertyValue;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Creation\CreationContext;
use Spatie\LaravelData\Support\DataProperty;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;

/**
 * Fills a page's property with the value its resolver returns. The property's declared type says when: a plain type at
 * once, ClosureLazy when the prop is sent, OptionalProp when a partial reload requests it, DeferProp after the page
 * shows, OnceProp once per client, AlwaysProp on every visit, partial ones too, and ScrollProp a page at a time.
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final readonly class DataResolver implements InjectsPropertyValue
{
    /**
     * The prop types a property may be declared with; each defers the read until Inertia needs it.
     */
    private const array PROPERTY_TYPES = [
        ClosureLazy::class,
        OptionalProp::class,
        DeferProp::class,
        OnceProp::class,
        AlwaysProp::class,
        LiveProp::class,
        ScrollProp::class,
    ];

    /**
     * The field of a scrolled list that holds its items, the part a further page adds to.
     */
    private const string SCROLLED_ITEMS = 'items';

    /**
     * @param  class-string<PageResolver<mixed>>  $resolver
     * @param  list<class-string>  $reloadSignals  the event groups whose changes reload a LiveProp
     * @param  array<string, mixed>  $parameters  the values the resolver's constructor takes by name beside its services
     * @param  int|null  $reloadPauseMilliseconds  the least time between two reloads of a LiveProp; none waits for none
     */
    public function __construct(
        public string $resolver,
        public array $reloadSignals = [],
        public array $parameters = [],
        public int|null $reloadPauseMilliseconds = null,
    ) {}

    /**
     * The property's value, or the prop that reads it when Inertia requests it.
     *
     * @param  DataProperty  $dataProperty
     * @param  mixed  $payload
     * @param  array<string, mixed>  $properties
     * @param  CreationContext<*>  $creationContext
     * @return mixed
     */
    #[Override]
    public function resolve(
        DataProperty $dataProperty,
        mixed $payload,
        array $properties,
        CreationContext $creationContext,
    ): mixed {
        $read = $this->sentValue(...);

        return match ($this->propertyTypeOf($dataProperty)->getOrElse(null)) {
            ClosureLazy::class => Lazy::closure($read),
            OptionalProp::class => new OptionalProp($read),
            DeferProp::class => new DeferProp($read),
            OnceProp::class => new OnceProp($read),
            AlwaysProp::class => new AlwaysProp($read),
            LiveProp::class => $this->liveProperty($read),
            ScrollProp::class => new ScrollProp($read, self::SCROLLED_ITEMS, self::scrollOf(...)),
            default => $this->read(),
        };
    }

    /**
     * A value in the payload never replaces the resolver's.
     */
    #[Override]
    public function shouldBeReplacedWhenPresentInPayload(): bool
    {
        return true;
    }

    /**
     * A prop that reads its value with the closure and is reloaded whenever one of the event groups changes, received
     * on the viewer's channel; for a page that builds a prop itself, such as one computed from its own methods.
     *
     * @param  Closure  $read
     * @param  list<class-string>  $reloadSignals
     * @param  int|null  $pauseMilliseconds  the least time between two reloads; none waits for none
     * @return LiveProp
     */
    public static function liveReadOf(Closure $read, array $reloadSignals, int|null $pauseMilliseconds = null): LiveProp
    {
        $guard = Container::getInstance()->make(Guard::class);
        $channel = ViewerChannel::of((string) $guard->id());
        $events = array_map(self::broadcastNameOf(...), $reloadSignals);

        $value = static fn (): mixed => Option::plainValueOf($read());

        return new LiveProp($value, $events, $channel, $pauseMilliseconds);
    }

    /**
     * A prop that reads its value with the closure when Inertia sends it; for a page that builds a prop itself.
     */
    public static function lazyReadOf(Closure $read): ClosureLazy
    {
        return Lazy::closure(static fn (): mixed => Option::plainValueOf($read()));
    }

    /**
     * A prop reloaded whenever one of its event groups changes, received on the viewer's channel.
     */
    private function liveProperty(Closure $read): LiveProp
    {
        return self::liveReadOf($read, $this->reloadSignals, $this->reloadPauseMilliseconds);
    }

    /**
     * Where a scrolled list's page sits among the others.
     */
    private static function scrollOf(ScrollMetadataProvider $list): ProvidesScrollMetadata
    {
        return $list->scroll();
    }

    /**
     * The name an event group is broadcast as, with the dot that makes Echo match it exactly.
     *
     * @param  class-string  $group
     * @return string
     */
    private static function broadcastNameOf(string $group): string
    {
        return '.'.LiveGroup::nameOf($group);
    }

    /**
     * The value as the page is sent it: what an Option holds, or null for none; any other value as it is.
     */
    private function sentValue(): mixed
    {
        return Option::plainValueOf($this->read());
    }

    /**
     * Works out the value through the resolver, made by the container.
     */
    private function read(): mixed
    {
        return Container::getInstance()->make($this->resolver, $this->parameters)->resolve();
    }

    /**
     * The prop type the property is declared with, or none for a value sent at once.
     *
     * @param  DataProperty  $property
     * @return Option<string>
     */
    private function propertyTypeOf(DataProperty $property): Option
    {
        foreach (self::PROPERTY_TYPES as $type) {
            if ($property->type->type->acceptsType($type)) {
                return Option::fromValue($type);
            }
        }

        return new None();
    }
}
