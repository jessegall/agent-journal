<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Charts\FrozenChartWriter;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\MessageFilters;
use Domain\JournalLinks\Data\Contract\ChangeData;
use Domain\JournalLinks\Data\Contract\ExchangeData;
use Domain\JournalLinks\Data\Contract\FileData;
use Domain\JournalLinks\Enums\LinkChangeType;
use Domain\JournalLinks\Models\JournalLink;
use Domain\JournalLinks\Models\LinkChange;
use Illuminate\Support\Collection;

/**
 * Writes what this journal has to say over a link, in a question and in an answer alike: its name, who takes part, how
 * far it is with the other and what changed here. The words are read when they are sent, so the newest ones go.
 */
final readonly class ExchangeWriter
{
    /**
     * How many changes go at once.
     */
    private const int AT_ONCE = 20;

    public function __construct(
        private InboxesApi $inboxes,
        private JournalName $name,
        private LocalMemberReader $members,
        private FrozenChartWriter $charts,
        private ActorResolver $actors,
    ) {}

    /**
     * All of it, the changes the other journal does not have yet from the first one on.
     */
    public function of(JournalLink $link): ExchangeData
    {
        $waiting = $link->waitingChanges(self::AT_ONCE + 1);

        $changes = $this->write($link, $waiting->take(self::AT_ONCE));

        return new ExchangeData(
            $this->name->toContract(),
            $this->members->of($link),
            ContractVersion::SPOKEN,
            ContractVersion::KNOWN_TYPES,
            $link->received_number,
            $changes,
            $waiting->count() > self::AT_ONCE,
        );
    }

    /**
     * That who shared the chat here left. It has a number of its own, so the host takes it as news.
     */
    public function goodbye(JournalLink $link): ExchangeData
    {
        $members = $this->members->among([$link->actor_id]);
        $ended = ChangeData::ended($link->last_number + 1);

        return new ExchangeData(
            $this->name->toContract(),
            $members,
            ContractVersion::SPOKEN,
            ContractVersion::KNOWN_TYPES,
            $link->received_number,
            [$ended],
            false,
        );
    }

    /**
     * The changes as the other journal gets them.
     *
     * @param  JournalLink  $link
     * @param  Collection<int, LinkChange>  $changes
     * @return list<ChangeData>
     */
    private function write(JournalLink $link, Collection $changes): array
    {
        if ($changes->isEmpty()) {
            return [];
        }

        $written = $changes->filter(static fn (LinkChange $change): bool => $change->type->is(LinkChangeType::Written));

        $filters = MessageFilters::inInbox($link->inbox_id->get())
            ->only($written->pluck('message_id')->unique()->values()->all())
            ->withQuoteAndFiles();

        $messages = $this->inboxes->findMessages($filters);

        $repliedIds = $messages->flatMap(static fn (MessageContract $message): array => [
            ...$message->repliesToMessageId,
        ]);

        $namedIds = $changes->pluck('message_id')->concat($repliedIds)->filter()->unique()->values()->all();
        $sharedIds = $link->sharedIdsOf($namedIds);
        $carried = $this->filesOf($link, $messages);
        $reader = $this->actors->actorOf($link->actor_id);
        $bodies = $messages->map(fn (MessageContract $message): string => $this->charts->textOf($message->body, $reader));

        return $changes
            ->map(static fn (LinkChange $change): ChangeData => match ($change->type) {
                LinkChangeType::Ended => ChangeData::ended($change->number),
                LinkChangeType::Written,
                LinkChangeType::Deleted => self::wordsOf($change, $messages, $bodies, $sharedIds, $carried),
                default => ChangeData::ofMember($change, Option::fromArraysValue($sharedIds, $change->message_id)),
            })
            ->values()
            ->all();
    }

    /**
     * The message of the change with the words it has now, or that it is gone.
     *
     * @param  LinkChange  $change
     * @param  Collection<string, covariant MessageContract>  $messages
     * @param  Collection<string, string>  $bodies
     * @param  array<string, string>  $sharedIds
     * @param  Option<array<string, list<array<string, mixed>>>>  $carried
     * @return ChangeData
     */
    private static function wordsOf(
        LinkChange $change,
        Collection $messages,
        Collection $bodies,
        array $sharedIds,
        Option $carried = new None(),
    ): ChangeData {
        if ($messages->has($change->message_id)) {
            $message = $messages[$change->message_id];

            return self::written($change, $message, $bodies[$change->message_id], $sharedIds, $carried);
        }

        return ChangeData::deleted($change->number, $change->message_id);
    }

    /**
     * What is sent about the files of the messages the other journal does not have yet, by the message; none when it
     * takes no files.
     *
     * @param  JournalLink  $link
     * @param  Collection<string, covariant MessageContract>  $messages
     * @return Option<array<string, list<array<string, mixed>>>>
     */
    private function filesOf(JournalLink $link, Collection $messages): Option
    {
        if (! $link->takesFiles()) {
            return new None();
        }

        $newIds = $link->undeliveredAmong($messages->keys()->values()->all());

        return new Some($messages->only($newIds)->map(self::fileDataOf(...))->all());
    }

    /**
     * What is sent about the files of the message.
     *
     * @param  MessageContract  $message
     * @return list<array<string, mixed>>
     */
    private static function fileDataOf(MessageContract $message): array
    {
        $files = [];

        foreach ($message->attachedUploads() as $file) {
            $files[] = FileData::of($file)->toArray();
        }

        return $files;
    }

    /**
     * The message with the words it has now.
     *
     * @param  LinkChange  $change
     * @param  MessageContract  $message
     * @param  string  $text  its words, with the numbers its charts read now
     * @param  array<string, string>  $sharedIds
     * @param  Option<array<string, list<array<string, mixed>>>>  $carried  the files that go along, by the message; none when none do
     * @return ChangeData
     */
    private static function written(
        LinkChange $change,
        MessageContract $message,
        string $text,
        array $sharedIds,
        Option $carried = new None(),
    ): ChangeData {
        $body = $carried
            ->map(static fn (): string => OutgoingText::of($text))
            ->getOrCall(static fn (): string => OutgoingText::withFileNames($message, $text));

        $files = $carried->flatMap(Option::fromArraysValue(?, $message->id));
        $repliesTo = $message->repliesToMessageId->flatMap(Option::fromArraysValue($sharedIds, ?));

        return ChangeData::from([
            'number' => $change->number,
            'type' => $change->type->value,
            'message' => $message->id,
            'revision' => max($change->revision, $message->version),
            'writer' => $message->actorId,
            'body' => $body,
            'repliesTo' => $repliesTo->getOrElse(''),
            'requestsAnswer' => $message->requestsAnswer,
            'files' => $files->getOrElse([]),
        ]);
    }
}
