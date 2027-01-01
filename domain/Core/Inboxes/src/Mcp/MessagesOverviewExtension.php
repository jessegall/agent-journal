<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Mcp;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\CurrentActor;
use App\Engine\Actors\OutsiderLabels;
use App\Engine\Records\Contracts\LinkReader;
use App\Engine\Records\RecordReference;
use App\Engine\States\OutsideWordsReader;
use App\Mcp\Contracts\OverviewExtension;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Message;
use Override;

/**
 * Adds the messages a record comes from to its overview, whole; those of a chat the reader is not in are left out.
 */
final readonly class MessagesOverviewExtension implements OverviewExtension
{
    public function __construct(
        private LinkReader $links,
        private ActorNameReader $names,
        private OutsiderLabels $outsiders,
        private CurrentActor $current,
        private OutsideWordsReader $outside,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fieldsOf(RecordReference $record): array
    {
        $messages = Message::queryUnder(Inbox::query())
            ->whereKey($this->links->idsWithSubject($record, Message::class))
            ->inInboxOf($this->current->actor())
            ->oldestFirst()
            ->orderBy('id')
            ->inParts()
            ->collect();

        $names = $this->names->namesOfOwners($messages);
        $labels = $this->outsiders->labelsOf($messages->pluck('actor_id')->map(strval(...))->values()->all());

        return [
            'messages' => $messages->map($this->fieldsOfMessage(?, $names, $labels))
                ->values()
                ->all(),
        ];
    }

    /**
     * The message as the overview gives it; of closed words from outside only who wrote them.
     *
     * @param  Message  $message
     * @param  array<string, string>  $names
     * @param  array<string, string>  $labels  the writers from outside the journal
     * @return array<string, mixed>
     */
    private function fieldsOfMessage(Message $message, array $names, array $labels): array
    {
        $fields = [
            'message' => RecordReference::to(Message::class, $message->id)->toText(),
            'number' => $message->number,
            'from' => $names[$message->actor_id],
            'at' => $message->created_at,
            'text' => $message->body,
        ];

        if (isset($labels[$message->actor_id])) {
            $fields['outside'] = $labels[$message->actor_id];
        }

        foreach ($this->outside->closedWriterOf($message->actor_id, $message->inbox_id) as $writer) {
            return [
                ...$fields,
                'from' => $writer,
                'text' => __('core.mcp.closed_words'),
            ];
        }

        return $fields;
    }
}
