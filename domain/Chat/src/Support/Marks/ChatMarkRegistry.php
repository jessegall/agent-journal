<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Marks;

use App\Domains\DomainEntry;
use App\Domains\DomainRegistry;
use App\States\Contracts\Events\Event;
use App\Support\Reflection\Contracts\ReflectorFactory;
use App\Support\Registry;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\Marks\ChatMark;
use Domain\Chat\Exceptions\AmbiguousChatMark;
use Domain\Chat\Exceptions\InvalidChatMarkRegistration;
use Domain\Chat\Exceptions\RepeatedChatMark;
use Domain\Chat\Listeners\Marks\ChatMarkFactory;

/**
 * Which factory makes the chat mark of an event: Chat registers Core's events and the events other domains export, by
 * class or interface, once; an event takes its own class's factory, else its nearest registered ancestor's, and two
 * equally near ancestors are refused.
 */
final class ChatMarkRegistry
{
    /**
     * @var Registry<class-string<ChatMarkFactory<*, ChatMark>>>
     */
    private Registry $factories;

    public function __construct(private readonly DomainRegistry $domains, private readonly ReflectorFactory $reflectors)
    {
        $this->factories = Registry::once(InvalidChatMarkRegistration::missing(...), RepeatedChatMark::forKey(...));
    }

    /**
     * @template E of Event
     * @template M of ChatMark
     *
     * @param  class-string<E>  $event
     * @param  class-string<ChatMarkFactory<E, M>>  $factory
     */
    public function register(string $event, string $factory): void
    {
        $this->assertMarkable($event);
        $this->factories->put($event, $factory);
    }

    /**
     * The factory that makes the event's mark, or none when no registration covers it.
     *
     * @param  class-string<Event>  $event
     * @return class-string<ChatMarkFactory<*, ChatMark>>|null
     *
     * @throws AmbiguousChatMark
     */
    public function factoryFor(string $event): string|null
    {
        $exactFactory = $this->factories->find($event);

        if ($exactFactory->isDefined()) {
            return $exactFactory->get();
        }

        $nearest = $this->nearestKeysOf($event);

        return match (count($nearest)) {
            0 => null,
            1 => $this->factories->get($nearest[0]),
            default => throw AmbiguousChatMark::forEvent($event, $nearest),
        };
    }

    /**
     * Chat marks an event of Core, one of its own, or one the owning domain exports; joining a group of Core does
     * not open another domain's own event.
     */
    private function assertMarkable(string $event): void
    {
        if (! $this->reflectors->find($event)->isDefined() || ! $this->reflectors->is($event, Event::class)) {
            throw InvalidChatMarkRegistration::notEvent($event);
        }

        $owner = array_find($this->domains->all(), fn (DomainEntry $entry) => $entry->ownsName($event));

        if ($owner === null || $owner->ownsName(ChatDomain::class) || $owner->exportsName($event)) {
            return;
        }

        throw InvalidChatMarkRegistration::unexported($event, $owner->name);
    }

    /**
     * The registered ancestors of the event with no registered ancestor nearer to it.
     *
     * @return list<class-string>
     */
    private function nearestKeysOf(string $event): array
    {
        /** @var list<class-string> $keys each key passed the event check when it was registered */
        $keys = $this->factories->keys();
        $matching = array_values(array_filter($keys, fn (string $key) => $this->reflectors->is($event, $key)));

        return array_values(array_filter($matching, fn (string $key) => ! $this->hasNearerThan($key, $matching)));
    }

    /**
     * @param  class-string  $key
     * @param  list<string>  $matching
     */
    private function hasNearerThan(string $key, array $matching): bool
    {
        return array_any($matching, fn (string $other) => $this->reflectors->isSubclassOf($other, $key));
    }
}
