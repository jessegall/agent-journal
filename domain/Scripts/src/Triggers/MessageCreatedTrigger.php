<?php

declare(strict_types=1);

namespace Domain\Scripts\Triggers;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorOriginReader;
use App\Engine\Bus\EventSourceRegistry;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Inboxes\Events\MessageCreated;
use Domain\Core\Inboxes\InboxesDomain;
use Domain\Scripts\Attributes\TriggeredBy;
use Domain\Scripts\Attributes\WordOf;
use Domain\Scripts\Contracts\ScriptTrigger;
use Domain\Scripts\Dto\MessageCreatedPayload;
use Override;

/**
 * A message written in a chat. A script reads it only for a member of that chat, and never one that someone of another
 * journal wrote.
 */
#[TriggeredBy(MessageCreated::class, 'Agent', 'User')]
#[WordOf(InboxesDomain::class, 'MessageCreated', MessageCreatedPayload::class)]
final readonly class MessageCreatedTrigger implements ScriptTrigger
{
    public function __construct(private EventSourceRegistry $sources, private ActorOriginReader $origins) {}

    /**
     * {@inheritDoc}
     *
     * @param  MessageCreated  $occurrence
     */
    #[Override]
    public function valuesFor(object $occurrence, Actor $actor): Option
    {
        if ($this->origins->originsOf([$occurrence->writerId]) !== []) {
            return None::create();
        }

        $routes = $this->sources->routesFor($occurrence, $actor);

        return Option::fromValue(array_first($routes))->map(MessageCreatedPayload::ofRoute($occurrence, ?));
    }
}
