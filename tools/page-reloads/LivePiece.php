<?php

declare(strict_types=1);

namespace Tools\PageReloads;

use App\Http\Live\LiveValueShown;

/**
 * A live piece of a page as it is sent: the events that change it and how big it is.
 */
final readonly class LivePiece
{
    /**
     * @param  string  $name
     * @param  list<string>  $events
     * @param  int  $bytes
     */
    public function __construct(public string $name, public array $events, public int $bytes) {}

    /**
     * Whether the whole value fits in a broadcast.
     */
    public function fitsBroadcast(): bool
    {
        return $this->bytes <= LiveValueShown::BYTES_LIMIT;
    }

    /**
     * The groups of the events after which the page asks the server for the value.
     *
     * @return list<string>
     */
    public function fetchedAt(): array
    {
        $fetching = array_filter($this->events, static fn (string $event): bool => ! LiveValueShown::isNamedBy($event));

        return array_values(array_unique(array_map(self::groupOf(...), $fetching)));
    }

    /**
     * The name of the piece with its size, whether it fits a broadcast and the events that have it fetched.
     */
    public function line(): string
    {
        $size = number_format($this->bytes).' bytes';

        return match (true) {
            $this->fetchedAt() === [] => "{$this->name}  {$size}  travels",
            $this->fitsBroadcast() => "{$this->name}  {$size}  can travel, fetched at ".implode(', ', $this->fetchedAt()),
            default => "{$this->name}  {$size}  too big to travel",
        };
    }

    /**
     * The group of the event, without the record it happened in.
     */
    private static function groupOf(string $event): string
    {
        return new ReloadEvent($event)->group();
    }
}
