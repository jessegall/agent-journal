<?php

declare(strict_types=1);

namespace Tools\PageReloads;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Inertia\LiveProp;
use Inertia\Response;
use Inertia\ResponseFactory;
use Override;

use function Illuminate\Support\enum_value;

/**
 * Takes the place of Inertia while a page is opened: it keeps the events each live piece names, and neither reads nor sends
 * what the pieces hold.
 */
final class ListenerRecorder extends ResponseFactory
{
    /**
     * The names of the events of each live piece; none before a page was shown.
     *
     * @var Option<array<string, list<string>>>
     */
    public private(set) Option $events;

    /**
     * The live pieces with their sizes; none before a page was shown, or when they are not measured.
     *
     * @var Option<list<LivePiece>>
     */
    public private(set) Option $measured;

    /**
     * The name of the component that draws the page shown last; none before a page was shown.
     *
     * @var Option<string>
     */
    public private(set) Option $component;

    /**
     * @param  class-string<JournalData>  $shown  the page, a card over it or what is around every page
     * @param  bool  $measures  whether the pieces are read, to know how big they are
     */
    public function __construct(private readonly string $shown, private readonly bool $measures = false)
    {
        $this->events = new None();
        $this->measured = new None();
        $this->component = new None();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function render($component, $props = []): Response
    {
        $pieces = array_filter($this->shown::from()->toArray(), self::isLive(...));

        $this->events = new Some(array_map(self::eventsOf(...), $pieces));
        $this->measured = Option::when($this->measures, fn (): array => self::measured($pieces));
        $this->component = new Some(strval(enum_value($component)));

        $this->flushShared();

        return parent::render($component);
    }

    /**
     * Whether the value is read again by itself; one without events is read with the page alone.
     */
    private static function isLive(mixed $value): bool
    {
        return $value instanceof LiveProp && $value->isLive();
    }

    /**
     * The pieces as they are sent, each with its size.
     *
     * @param  array<string, LiveProp>  $pieces
     * @return list<LivePiece>
     */
    private static function measured(array $pieces): array
    {
        $measured = [];

        foreach ($pieces as $name => $piece) {
            $sent = json_encode($piece(), JSON_THROW_ON_ERROR);

            $measured[] = new LivePiece($name, self::eventsOf($piece), strlen($sent));
        }

        return $measured;
    }

    /**
     * The names of the events after which the piece is read again.
     *
     * @return list<string>
     */
    private static function eventsOf(LiveProp $piece): array
    {
        return array_values(array_unique(array_merge(...array_column($piece->liveListeners(), 'events'))));
    }
}
