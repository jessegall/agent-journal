<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Replies;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Inboxes\Contracts\TaggedReplyLimit;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Dto\MessageOrigin;
use Domain\Core\Inboxes\Dto\TaggedReplyBody;
use Domain\Core\Inboxes\Dto\TaggedTarget;
use Domain\Core\Inboxes\Enums\TagRefusal;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Message;
use Domain\Core\Inboxes\Support\HeldBackReplies;
use Illuminate\Support\Collection;

/**
 * Writes the words of each block in the inbox its command names.
 */
final readonly class TaggedReplyWriter
{
    public function __construct(private Journal $journal) {}

    /**
     * Where each block goes, by its place, read with one query for the inboxes they name; none for one the actor may not
     * write in or whose message is not there, which the turn's inbox announces.
     *
     * @param  list<TaggedReplyBody>  $replies
     * @param  Actor  $actor
     * @param  Inbox  $turnInbox
     * @return list<Option<TaggedTarget>>
     */
    public function targetsOf(array $replies, Actor $actor, Inbox $turnInbox): array
    {
        $inboxIds = array_values(
            array_unique(array_map(static fn (TaggedReplyBody $reply): string => $reply->inboxId, $replies)),
        );

        if ($inboxIds === []) {
            return [];
        }

        $inboxes = Inbox::query()->whereKey($inboxIds)->withWriter($actor)->get()->keyBy('id');
        $messageIds = [];

        foreach ($replies as $reply) {
            foreach ($reply->messageId as $messageId) {
                $messageIds[] = $messageId;
            }
        }

        $roots = Inbox::query()->whereKey($inboxes->keys());
        $messages = Message::queryUnder($roots)->whereKey(array_unique($messageIds))->get()->keyBy('id');
        $targets = [];

        foreach ($replies as $reply) {
            $targets[] = $this->targetOf($reply, $inboxes, $messages, $actor, $turnInbox);
        }

        return $targets;
    }

    /**
     * The messages the targets answer.
     *
     * @param  list<Option<TaggedTarget>>  $targets
     * @return list<Option<Message>>
     */
    public function answeredBy(array $targets): array
    {
        return array_map(self::messageOf(...), $targets);
    }

    /**
     * Writes the blocks and gives the message of each, at its place; a block without a target has none, and neither does
     * one that answers a message of the turn's own inbox the actor settled in an earlier turn.
     *
     * @param  list<TaggedReplyBody>  $replies
     * @param  list<Option<TaggedTarget>>  $targets
     * @param  Inbox  $inbox  the inbox the turn works in
     * @param  DriverRun  $run
     * @param  Actor  $actor
     * @param  MessageOrigin  $origin
     * @param  HeldBackReplies  $held  the blocks a guard held back, by their place
     * @param  Option<Message>  $given  the message the turn was given
     * @return array<int, Message>
     */
    public function write(
        array $replies,
        array $targets,
        Inbox $inbox,
        DriverRun $run,
        Actor $actor,
        MessageOrigin $origin,
        HeldBackReplies $held,
        Option $given = new None(),
    ): array {
        $written = [];
        $inboxIds = [];
        $messageIds = [];
        $keys = [];

        foreach ($targets as $position => $target) {
            foreach ($target as $found) {
                $inboxIds[] = $found->inbox->id;

                array_push($messageIds, ...$found->message->map(static fn (Message $message): string => $message->id));
                array_push($keys, ...$origin->at($position)->sendKey);
            }
        }

        if ($inboxIds === []) {
            return [];
        }

        $roots = Inbox::query()->whereKey(array_unique($inboxIds));

        $prior = Message::queryUnder($roots)->whereIn('replies_to_message_id', array_unique($messageIds))
            ->forActor($actor)->writtenFrom($run->created_at)->get()
            ->groupBy(static fn (Message $message): string => $message->replies_to_message_id->get());

        $settled = Message::queryUnder($roots)->whereIn('replies_to_message_id', array_unique($messageIds))
            ->forActor($actor)->toBase()->distinct()->pluck('replies_to_message_id')->all();

        $settled = collect($settled);

        $sent = Message::queryUnder($roots)->where('actor_id', $actor->actorId())
            ->whereIn('send_key', array_unique($keys))->get()->groupBy('send_key');

        foreach ($replies as $position => $reply) {
            $data = CreateMessageData::new($reply->body);
            $placed = $origin->at($position);

            foreach ($targets[$position] as $target) {
                $attempt = $held->unlessHeldBack($position, fn (): Option => $this->writtenTo(
                    $target, $data, $placed, $inbox, $actor, $prior, $sent, $settled, $given,
                ));

                foreach ($attempt as $message) {
                    $written[$position] = $message;
                }
            }
        }

        return $written;
    }

    /**
     * The message of the block at its target; none when it answers a message of the turn's own inbox the actor settled
     * in an earlier turn.
     *
     * @param  TaggedTarget  $target
     * @param  CreateMessageData  $data
     * @param  MessageOrigin  $placed
     * @param  Inbox  $inbox
     * @param  Actor  $actor
     * @param  Collection<string, \Illuminate\Database\Eloquent\Collection<int, Message>>  $prior
     * @param  Collection<string, \Illuminate\Database\Eloquent\Collection<int, Message>>  $sent
     * @param  Collection<int, string>  $settled
     * @param  Option<Message>  $given
     * @return Option<Message>
     */
    private function writtenTo(
        TaggedTarget $target,
        CreateMessageData $data,
        MessageOrigin $placed,
        Inbox $inbox,
        Actor $actor,
        Collection $prior,
        Collection $sent,
        Collection $settled,
        Option $given = new None(),
    ): Option {
        $previous = $placed->sendKey->flatMap(static fn (string $key): Option => self::sentTo(
            $target->inbox,
            $sent->get($key, new Collection()),
        ));

        if ($previous->isDefined()) {
            return $previous;
        }

        if ($target->message->isEmpty()) {
            return new Some($target->inbox->addMessage($actor, $data, $placed));
        }

        $answered = $target->message->filterNot(
            static fn (Message $named): bool => $named->root->is($inbox) && $settled->containsStrict($named->id)
                && $given->filter($named->is(...))->isEmpty(),
        );

        return $answered->map(static function (Message $named) use ($actor, $data, $placed, $prior, $settled): Message {
            $replies = $prior->get($named->id, new \Illuminate\Database\Eloquent\Collection());
            $message = $named->root->addTaggedReply($actor, $named, $data, $replies, $placed);

            if ($message->replies_to_message_id->isSameAs(new Some($named->id))) {
                $prior->put($named->id, $replies->push($message));

                $settled->push($named->id);
            }

            return $message;
        });
    }

    /**
     * Where the block goes; the actor writes there only when the inbox's policy lets it.
     *
     * @param  TaggedReplyBody  $reply
     * @param  Collection<string, Inbox>  $inboxes
     * @param  Collection<string, Message>  $messages
     * @param  Actor  $actor
     * @param  Inbox  $turnInbox
     * @return Option<TaggedTarget>
     */
    private function targetOf(
        TaggedReplyBody $reply,
        Collection $inboxes,
        Collection $messages,
        Actor $actor,
        Inbox $turnInbox,
    ): Option {
        $allowed = Option::fromValue($inboxes->get($reply->inboxId))
            ->filter($this->isWithinLimits($actor, ?));

        foreach ($allowed as $inbox) {
            foreach ($reply->messageId as $messageId) {
                $named = Option::fromValue($messages->get($messageId))
                    ->filter(static fn (Message $message): bool => $message->inbox_id === $inbox->id);

                if ($named->isEmpty()) {
                    $turnInbox->refuseTaggedWords($actor, $reply, TagRefusal::NoSuchMessage);
                }

                return $named->map(static function (Message $found) use ($inbox): TaggedTarget {
                    $found->setRelation('root', $inbox);

                    return new TaggedTarget($inbox, new Some($found));
                });
            }

            return new Some(new TaggedTarget($inbox, new None()));
        }

        $turnInbox->refuseTaggedWords($actor, $reply, TagRefusal::MayNotWrite);

        return new None();
    }

    /**
     * Whether no other domain keeps the actor's reply tags out of the inbox.
     */
    private function isWithinLimits(Actor $actor, Inbox $inbox): bool
    {
        $limits = $this->journal->extensions()->implementing(TaggedReplyLimit::class)->make();

        foreach ($limits as $limit) {
            if (! $limit->allows($actor->actorId(), $inbox->id)) {
                return false;
            }
        }

        return true;
    }

    /**
     * The message of those sent with the key that stands in the inbox; none when there is none.
     *
     * @param  Inbox  $inbox
     * @param  Collection<int, Message>  $sent
     * @return Option<Message>
     */
    private static function sentTo(Inbox $inbox, Collection $sent): Option
    {
        $message = $sent->first(static fn (Message $message): bool => $message->inbox_id === $inbox->id);

        return Option::fromValue($message);
    }

    /**
     * The message the target names, when there is a target.
     *
     * @param  Option<TaggedTarget>  $target
     * @return Option<Message>
     */
    private static function messageOf(Option $target = new None()): Option
    {
        return $target->flatMap(static fn (TaggedTarget $found): Option => $found->message);
    }
}
