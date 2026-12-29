<?php

declare(strict_types=1);

namespace App\Http\Live;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Broadcasting\ShouldRescue;
use Inertia\Inertia;
use Override;

/**
 * A new live value on its way to the pages that show it, which take it from the broadcast and ask the server nothing.
 */
#[NamedByTheServer]
abstract readonly class LiveValueShown implements ShouldBroadcast, ShouldRescue
{
    use BroadcastsAfterAnswer;

    /**
     * The most bytes the value takes in a broadcast; a broadcast service refuses bigger messages.
     */
    public const int BYTES_LIMIT = 8_000;

    /**
     * What the names of all such broadcasts begin with.
     */
    private const string NAME_PREFIX = 'value.';

    /**
     * @param  list<string>  $viewerIds
     * @param  string  $subject  what the value is about, such as a chat
     * @param  mixed  $value  the same as the page gives Inertia when it loads
     */
    public function __construct(public array $viewerIds, public string $subject, private mixed $value) {}

    /**
     * The name the value has on the page.
     */
    abstract protected static function valueName(): string;

    /**
     * The name a page that shows the value of the subject listens for.
     */
    final public static function nameAt(string $subject): string
    {
        return self::NAME_PREFIX.static::valueName().'@'.$subject;
    }

    /**
     * Whether the name a page listens for is that of a value on its way.
     */
    final public static function isNamedBy(string $event): bool
    {
        return str_starts_with(ltrim($event, '.'), self::NAME_PREFIX);
    }

    /**
     * {@inheritDoc}
     *
     * @return list<PrivateChannel>
     */
    #[Override]
    final public function broadcastOn(): array
    {
        return array_map(ViewerChannel::of(...), $this->viewerIds);
    }

    /**
     * The broadcast name for this subject.
     */
    final public function broadcastAs(): string
    {
        return static::nameAt($this->subject);
    }

    /**
     * The value under its name on the page; without it when it is too big to send, and the page then reads it itself.
     *
     * @return array<string, mixed>
     */
    final public function broadcastWith(): array
    {
        $sent = Inertia::broadcastProps([static::valueName() => $this->value]);

        if (strlen(json_encode($sent, JSON_THROW_ON_ERROR)) > self::BYTES_LIMIT) {
            return [];
        }

        return $sent;
    }
}
