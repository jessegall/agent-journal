<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\SourceOf;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\EventSource;
use App\Engine\Bus\Data\EventRouteData;
use App\Engine\Domains\ModelQuery;
use App\Engine\Options\Some;
use Domain\Core\Inboxes\Events\MessageCreated;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Message;
use Override;

/**
 * The facts of a new message, for the members of its inbox.
 */
#[SourceOf(MessageCreated::class)]
final readonly class MessageCreatedSource implements EventSource
{
    /**
     * {@inheritDoc}
     *
     * @param  MessageCreated  $event
     */
    #[Override]
    public function routesOf(BusMessage $event): array
    {
        return self::routesIn($event, self::messageOf($event));
    }

    /**
     * {@inheritDoc}
     *
     * @param  MessageCreated  $event
     */
    #[Override]
    public function routesFor(BusMessage $event, Actor $actor): array
    {
        $visible = self::messageOf($event)->inInboxOf($actor);

        return self::routesIn($event, $visible);
    }

    /**
     * The route of the message, while it is still there.
     *
     * @param  MessageCreated  $event
     * @param  ModelQuery<Message>  $messages
     * @return list<EventRouteData>
     */
    private static function routesIn(MessageCreated $event, ModelQuery $messages): array
    {
        $routes = [];

        foreach ($messages->get() as $message) {
            $body = $event->bodyAtCreation();

            if ($body->isEmpty() && $message->version === 1) {
                $body = new Some($message->body);
            }

            foreach ($body as $text) {
                $routes[] = $message->asRoute($text);
            }
        }

        return $routes;
    }

    /**
     * The message that was written.
     *
     * @param  MessageCreated  $event
     * @return ModelQuery<Message>
     */
    private static function messageOf(MessageCreated $event): ModelQuery
    {
        return Message::queryUnder(Inbox::query()->whereKey($event->inboxId))->whereKey($event->messageId);
    }
}
