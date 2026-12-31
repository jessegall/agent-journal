<?php

declare(strict_types=1);

namespace App\Http\Attributes;

use App\Engine\Attributes\KeyedByName;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Http\Data\Contracts\ScrollMetadataProvider;
use App\Http\Live\LateLiveValue;
use App\Http\Live\LateOnceValue;
use App\Http\Live\LateOptionalValue;
use App\Http\Live\LiveGroup;
use App\Http\Live\ViewerChannel;
use App\Http\Pages\Contracts\PageReader;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Pages\Contracts\PlacedResolver;
use App\Http\Pages\Contracts\SignalledResolver;
use Attribute;
use Closure;
use Illuminate\Broadcasting\PrivateChannel;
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
 * Fills a page's property from its resolver; the declared type says when it is read, such as ClosureLazy when the prop
 * is sent, OptionalProp on a partial reload, DeferProp after the page shows, OnceProp once per client, AlwaysProp on
 * every visit and ScrollProp a page at a time, and LiveProp beside it reads it again after its events.
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final readonly class DataResolver implements InjectsPropertyValue
{
    /**
     * Inertia's prop types a property may be declared with; each defers the read until Inertia needs it.
     */
    private const array PROPERTY_TYPES = [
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
     * @param  class-string<PageResolver<mixed>|PageReader<mixed>>  $resolver
     * @param  list<class-string>  $reloadSignals  the event groups whose changes reload a LiveProp
     * @param  array<string, mixed>  $parameters  the values the resolver's constructor takes by name beside its services
     * @param  string  $group  the request a DeferProp is read in, with the others of its group
     * @param  Option<int>  $reloadPauseMilliseconds  the least time between two reloads of a LiveProp
     */
    public function __construct(
        public string $resolver,
        public array $reloadSignals = [],
        #[KeyedByName('the name of each constructor parameter of the resolver')]
        public array $parameters = [],
        public string $group = 'default',
        public Option $reloadPauseMilliseconds = new None(),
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
            DeferProp::class => new DeferProp($read, $this->group),
            OnceProp::class => $this->onceProperty($dataProperty, $read),
            AlwaysProp::class => new AlwaysProp($read),
            LiveProp::class => $this->liveProperty($read),
            ScrollProp::class => self::scrolledReadOf($read),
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
     * @param  Option<int>  $pauseMilliseconds  the least time between two reloads
     * @return LiveProp
     */
    public static function liveReadOf(
        Closure $read,
        array $reloadSignals,
        Option $pauseMilliseconds = new None(),
    ): LiveProp {
        $events = array_map(self::broadcastNameOf(...), $reloadSignals);

        return self::liveReadOfEvents($read, $events, $pauseMilliseconds);
    }

    /**
     * A prop reloaded whenever one of its event groups changes, which are worked out only when it is sent, as they depend on
     * what it shows.
     *
     * @param  Closure  $read
     * @param  Closure(): list<class-string>  $reloadSignals
     * @return LiveProp
     */
    public static function liveReadWithLateSignals(Closure $read, Closure $reloadSignals): LiveProp
    {
        return self::liveReadWithLateEvents(
            $read,
            static fn (): array => array_map(self::broadcastNameOf(...), $reloadSignals()),
        );
    }

    /**
     * A live page value supplied by a reader.
     *
     * @param  PageReader<mixed>  $reader
     * @param  Option<int>  $pauseMilliseconds
     * @return LiveProp
     */
    public static function liveReadOfReader(PageReader $reader, Option $pauseMilliseconds = new None()): LiveProp
    {
        return self::liveReadWithLateEvents(
            $reader->read(...),
            static fn (): array => array_map(self::signalName(...), $reader->reloadSignals()),
            $pauseMilliseconds,
        );
    }

    /**
     * A prop whose named broadcast events are resolved only when the prop is sent.
     *
     * @param  Closure  $read
     * @param  Closure(): list<string>  $events
     * @param  Option<int>  $pauseMilliseconds  the least time between two reloads
     * @return LiveProp
     */
    public static function liveReadWithLateEvents(
        Closure $read,
        Closure $events,
        Option $pauseMilliseconds = new None(),
    ): LiveProp {
        $value = self::plainReadOf($read, ...);

        return new LateLiveValue($value, $events, self::viewerChannel(), $pauseMilliseconds);
    }

    /**
     * A prop the page starts without, as what it shows first holds the same, and that is read whenever one of the events
     * comes.
     *
     * @param  Closure(): mixed  $read
     * @param  Closure(): list<string>  $events  the names of the events, worked out when the page is sent
     * @return LateOptionalValue
     */
    public static function optionalReadWithLateEvents(Closure $read, Closure $events): LateOptionalValue
    {
        $value = self::plainReadOf($read, ...);

        return new LateOptionalValue($value, $events, self::viewerChannel());
    }

    /**
     * A prop about one record that reads its value with the closure and is reloaded whenever one of the event groups
     * changes, a group placed in records only when it changes in this one; received on the viewer's channel.
     *
     * @param  Closure  $read
     * @param  list<class-string>  $reloadSignals
     * @param  RecordReference  $place
     * @return LiveProp
     */
    public static function liveReadInRecord(
        Closure $read,
        array $reloadSignals,
        RecordReference $place,
    ): LiveProp {
        $events = array_map(self::broadcastNameAt(?, $place), $reloadSignals);

        return self::liveReadOfEvents($read, $events);
    }

    /**
     * A list that is read a page at a time as the viewer scrolls; for a page that builds a prop itself.
     *
     * @template TList
     *
     * @param  Closure(): TList  $read
     * @return ScrollProp<TList>
     */
    public static function scrolledReadOf(Closure $read): ScrollProp
    {
        /**
         * @var ScrollProp<TList>
         */
        return new ScrollProp($read, self::SCROLLED_ITEMS, self::scrollOf(...));
    }

    /**
     * A prop that reads its value with the closure when Inertia sends it; for a page that builds a prop itself.
     */
    public static function lazyReadOf(Closure $read): ClosureLazy
    {
        return Lazy::closure(static fn (): mixed => Option::plainValueOf($read()));
    }

    /**
     * A prop reloaded whenever one of its event groups changes, received on the viewer's channel; one whose resolver is
     * about one record gets the groups placed in records only as they change in that record, found when it is sent.
     */
    private function liveProperty(Closure $read): LiveProp
    {
        if (is_a($this->resolver, PageReader::class, true)) {
            return self::liveReadWithLateEvents($read, $this->lateEvents(...), $this->reloadPauseMilliseconds);
        }

        $resolver = $this->resolverObject();

        if ($resolver instanceof SignalledResolver) {
            return self::liveReadWithLateEvents($read, $this->lateEvents(...), $this->reloadPauseMilliseconds);
        }

        if (! $resolver instanceof PlacedResolver) {
            return self::liveReadOf($read, $this->reloadSignals, $this->reloadPauseMilliseconds);
        }

        $events = $this->placedEventsOf($resolver, ...);

        return self::liveReadWithLateEvents($read, $events, $this->reloadPauseMilliseconds);
    }

    /**
     * A prop the browser gets once; one declared as a LiveProp too is read again after its event groups, which its resolver
     * names when they are known only once the prop is sent.
     */
    private function onceProperty(DataProperty $property, Closure $read): OnceProp
    {
        if (! $property->type->type->acceptsType(LiveProp::class)) {
            return new OnceProp($read);
        }

        return new LateOnceValue($read, $this->lateEvents(...), self::viewerChannel(), $this->reloadPauseMilliseconds);
    }

    /**
     * The names of the broadcasts of the event groups the resolver names, or of those of the attribute.
     *
     * @return list<string>
     */
    private function lateEvents(): array
    {
        $resolver = $this->resolverObject();

        $signals = $resolver instanceof SignalledResolver || $resolver instanceof PageReader
            ? $resolver->reloadSignals()
            : $this->reloadSignals;

        return array_map(self::signalName(...), $signals);
    }

    /**
     * The broadcast name for an event group or an exact broadcast.
     *
     * @param  class-string|array{broadcastName: string}  $signal
     * @return string
     */
    private static function signalName(string|array $signal): string
    {
        if (is_array($signal)) {
            return $signal['broadcastName'];
        }

        return self::broadcastNameOf($signal);
    }

    /**
     * A prop that reads its value with the closure and is reloaded at each of the broadcasts, on the viewer's channel.
     *
     * @param  Closure  $read
     * @param  list<string>  $events
     * @param  Option<int>  $pauseMilliseconds  the least time between two reloads
     * @return LiveProp
     */
    private static function liveReadOfEvents(
        Closure $read,
        array $events,
        Option $pauseMilliseconds = new None(),
    ): LiveProp {
        // The events can all be of domains that are switched off, and then the page alone reads it.
        if ($events === []) {
            return self::liveReadWithLateEvents($read, static fn (): array => []);
        }

        return new LiveProp(
            static fn (): mixed => Option::plainValueOf($read()),
            $events,
            self::viewerChannel(),
            $pauseMilliseconds->getOrElse(null),
        );
    }

    /**
     * The channel on which the changes the viewer may see are broadcast.
     */
    private static function viewerChannel(): PrivateChannel
    {
        $guard = Container::getInstance()->make(Guard::class);

        return ViewerChannel::of((string) $guard->id());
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
    public static function broadcastNameOf(string $group): string
    {
        return '.'.LiveGroup::listenedNameOf($group);
    }

    /**
     * The name a page about the record listens for to get an event group, with the dot that makes Echo match it
     * exactly.
     *
     * @param  class-string  $group
     * @param  RecordReference  $place
     * @return string
     */
    public static function broadcastNameAt(string $group, RecordReference $place): string
    {
        return '.'.LiveGroup::listenedNameAt($group, $place);
    }

    /**
     * The names a page that shows several records listens for to get the event groups as they happen in those records,
     * with the dot that makes Echo match them exactly.
     *
     * @param  list<class-string>  $groups
     * @param  list<RecordReference>  $records
     * @return list<string>
     */
    public static function broadcastNamesAt(array $groups, array $records): array
    {
        return array_map(static fn (string $name): string => '.'.$name, LiveGroup::listenedNamesAt($groups, $records));
    }

    /**
     * The value as the page is sent it: what an Option holds, or null for none; any other value as it is.
     */
    private function sentValue(): mixed
    {
        return Option::plainValueOf($this->read());
    }

    /**
     * Works out the value through the resolver.
     */
    private function read(): mixed
    {
        $resolver = $this->resolverObject();

        if ($resolver instanceof PageReader) {
            return $resolver->read();
        }

        return $resolver->resolve();
    }

    /**
     * The resolver, made by the container.
     *
     * @return PageResolver<mixed>|PageReader<mixed>
     */
    private function resolverObject(): PageResolver|PageReader
    {
        return Container::getInstance()->make($this->resolver, $this->parameters);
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

        // Spatie keeps its own lazy type apart from the other types of the property, wherever it stands among them.
        if ($property->type->lazyType === ClosureLazy::class) {
            return new Some(ClosureLazy::class);
        }

        return new None();
    }

    /**
     * What the closure reads, with an Option as its plain value.
     */
    private static function plainReadOf(Closure $read): mixed
    {
        return Option::plainValueOf($read());
    }

    /**
     * The names of the events of the reload signals in the place of the resolver.
     *
     * @param  PlacedResolver  $resolver
     * @return list<string>
     */
    private function placedEventsOf(PlacedResolver $resolver): array
    {
        return array_map(self::broadcastNameAt(?, $resolver->place()), $this->reloadSignals);
    }
}
