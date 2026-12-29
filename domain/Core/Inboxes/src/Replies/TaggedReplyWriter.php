<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Replies;

use App\Authorization\Authorize;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Dto\MessageOrigin;
use Domain\Core\Inboxes\Dto\TaggedReplyBody;
use Domain\Core\Inboxes\Dto\TaggedTarget;
use Domain\Core\Inboxes\Enums\TagRefusal;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Message;
use Domain\Core\Inboxes\Support\HeldBackReplies;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Support\Collection;

/**
 * Writes the words of each block in the inbox its command names.
 */
final readonly class TaggedReplyWriter
{
    public function __construct(private Gate $gate) {}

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

        $inboxes = Inbox::query()->whereKey($inboxIds)->get()->keyBy('id');
        $targets = [];

        foreach ($replies as $reply) {
            $targets[] = $this->targetOf($reply, $inboxes, $actor, $turnInbox);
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
        return array_map(
            static fn (Option $target): Option => $target->flatMap(static fn (TaggedTarget $found): Option => $found->message),
            $targets,
        );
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

        foreach ($replies as $position => $reply) {
            $data = CreateMessageData::new($reply->body);
            $placed = $origin->at($position);

            foreach ($targets[$position] as $target) {
                $attempt = $held->unlessHeldBack(
                    $position,
                    fn (): Option => $this->writtenTo($target, $data, $placed, $inbox, $run, $actor, $given),
                );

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
     * @param  DriverRun  $run
     * @param  Actor  $actor
     * @param  Option<Message>  $given
     * @return Option<Message>
     */
    private function writtenTo(
        TaggedTarget $target,
        CreateMessageData $data,
        MessageOrigin $placed,
        Inbox $inbox,
        DriverRun $run,
        Actor $actor,
        Option $given = new None(),
    ): Option {
        $sent = $placed->sendKey->flatMap(
            static fn (string $key): Option => $target->inbox->messages()->sentAs($actor->actorId(), $key)->option(),
        );

        if ($sent->isDefined()) {
            return $sent;
        }

        if ($target->message->isEmpty()) {
            return new Some($target->inbox->addMessage($actor, $data, $placed));
        }

        $answered = $target->message->filterNot(
            static fn (Message $named): bool => $named->root->is($inbox) && $named->isSettledBefore($actor, $given),
        );

        return $answered->map(
            static fn (Message $named): Message => $named->root->addTaggedReply($actor, $run, $named, $data, $placed),
        );
    }

    /**
     * Where the block goes; the actor writes there only when the inbox's policy lets it.
     *
     * @param  TaggedReplyBody  $reply
     * @param  Collection<string, Inbox>  $inboxes
     * @param  Actor  $actor
     * @param  Inbox  $turnInbox
     * @return Option<TaggedTarget>
     */
    private function targetOf(TaggedReplyBody $reply, Collection $inboxes, Actor $actor, Inbox $turnInbox): Option
    {
        $allowed = Option::fromValue($inboxes->get($reply->inboxId))
            ->filter(fn (Inbox $inbox): bool => $this->gate->forUser($actor)->allows(Authorize::Use, $inbox));

        foreach ($allowed as $inbox) {
            foreach ($reply->messageId as $messageId) {
                $named = Option::fromValue($inbox->getMessages([$messageId])->first());

                if ($named->isEmpty()) {
                    $turnInbox->refuseTaggedWords($actor, $reply->inboxId, TagRefusal::NoSuchMessage);
                }

                return $named->map(static fn (Message $found): TaggedTarget => new TaggedTarget($inbox, new Some($found)));
            }

            return new Some(new TaggedTarget($inbox, new None()));
        }

        $turnInbox->refuseTaggedWords($actor, $reply->inboxId, TagRefusal::MayNotWrite);

        return new None();
    }
}
