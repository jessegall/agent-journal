<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Support;

use App\Http\Live\RecordsChanged;
use Closure;
use Domain\Chat\Http\Requests\ChatRequest;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Support\Facades\Event;
use Inertia\Support\Header;
use Tests\Support\EngineTestCase;

/**
 * A chat page that stays open in a test: it listens to what is broadcast to its viewer and reads again the pieces that
 * show it, as the browser does, and counts those requests and their bytes.
 */
final class OpenChatPage
{
    /**
     * How many requests the page made since it opened.
     */
    public private(set) int $requests = 0;

    /**
     * How many bytes those requests brought.
     */
    public private(set) int $bytes = 0;

    /**
     * What each piece showed last, by its name.
     *
     * @var array<string, mixed>
     */
    public private(set) array $props;

    /**
     * The events each live piece is read again for, by its name.
     *
     * @var array<string, list<string>>
     */
    private array $listeners;

    /**
     * The names of the events broadcast to the viewer since the last read.
     *
     * @var list<string>
     */
    public private(set) array $broadcastNames = [];

    /**
     * The pieces the last read made the page read once more, by what that read itself changed.
     *
     * @var list<string>
     */
    public private(set) array $staleAfterRead = [];

    /**
     * @param  EngineTestCase  $test
     * @param  string  $address
     * @param  array<string, mixed>  $page
     */
    private function __construct(
        private readonly EngineTestCase $test,
        private readonly string $address,
        private readonly array $page,
    ) {
        $this->props = $page['props'];
        $this->listeners = self::listenersIn($page);
    }

    /**
     * Opens the page of the address and has it listen.
     */
    public static function open(EngineTestCase $test, string $address): self
    {
        $open = new self($test, $address, $test->get($address)->assertOk()->viewData('page'));

        Event::listen('*', $open->keepName(...));

        return $open;
    }

    /**
     * Reads a piece the page starts without, such as what a card holds once it opens.
     */
    public function show(string $piece): void
    {
        $this->read([$piece]);
    }

    /**
     * The pieces the page reads again for what the work changes, in the order of their names.
     *
     * @param  Closure(): mixed  $work
     * @return list<string>
     */
    public function readsFor(Closure $work): array
    {
        $this->test->travel(10)->seconds();

        $this->broadcastNames = [];

        $work();

        $stale = $this->stalePieces();
        $names = $this->broadcastNames;

        $this->broadcastNames = [];

        if ($stale !== []) {
            $this->read($stale);
        }

        $this->staleAfterRead = $this->stalePieces();
        $this->broadcastNames = [...$names, ...$this->broadcastNames];

        return $stale;
    }

    /**
     * The pieces that show what was broadcast, in the order of their names.
     *
     * @return list<string>
     */
    private function stalePieces(): array
    {
        $stale = array_keys(array_filter(
            $this->listeners,
            fn (array $events): bool => array_intersect($events, $this->broadcastNames) !== [],
        ));

        sort($stale);

        return $stale;
    }

    /**
     * The events the piece is read again for.
     *
     * @param  string  $piece
     * @return list<string>
     */
    public function eventsOf(string $piece): array
    {
        return $this->listeners[$piece];
    }

    /**
     * Reads the pieces again in one request.
     *
     * @param  list<string>  $pieces
     */
    private function read(array $pieces): void
    {
        $cursor = $this->props['newestEntries']['changeCursor'] ?? $this->props['entries']['changeCursor'];

        $response = $this->test->get($this->address, [
            Header::INERTIA => 'true',
            Header::VERSION => $this->page['version'],
            Header::PARTIAL_COMPONENT => $this->page['component'],
            Header::PARTIAL_ONLY => implode(',', $pieces),
            ChatRequest::CHANGE_CURSOR_HEADER => $cursor,
        ])->assertOk();

        $this->requests++;
        $this->bytes += strlen((string) $response->getContent());
        $this->props = [...$this->props, ...$response->json('props')];
        $this->listeners = [...$this->listeners, ...self::listenersIn($response->json())];
    }

    /**
     * Keeps the name of an event that is broadcast without the value of a piece.
     *
     * @param  string  $name
     * @param  array<array-key, mixed>  $payload
     */
    private function keepName(string $name, array $payload): void
    {
        $event = $payload[0] ?? null;

        if ($event instanceof RecordsChanged) {
            $this->broadcastNames[] = '.'.$event->group;
        } elseif ($event instanceof ShouldBroadcast && ! array_key_exists('__inertia', $event->broadcastWith())) {
            $this->broadcastNames[] = '.'.$event->broadcastAs();
        }
    }

    /**
     * The events of each live piece the page holds.
     *
     * @param  array<string, mixed>  $page
     * @return array<string, list<string>>
     */
    private static function listenersIn(array $page): array
    {
        return array_map(
            static fn (array $piece): array => array_merge(...array_column($piece['listeners'], 'events')),
            $page['liveProps'] ?? [],
        );
    }
}
