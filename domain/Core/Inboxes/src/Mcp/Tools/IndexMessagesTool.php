<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Exceptions\RecordMissing;
use App\Mcp\Attributes\SafeWithOutsiders;
use App\Mcp\IndexTool;
use Domain\Core\Inboxes\Http\Filters\MessageListFilter;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Message;
use Domain\Core\Inboxes\Support\OutsiderLabels;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * @extends IndexTool<Message>
 */
#[Name('messages_index')]
#[Policy(Inbox::class, Authorize::Read)]
#[SafeWithOutsiders(chatField: new Some('inbox'))]
#[Description('inboxes.mcp.tools.index_messages.description')]
final class IndexMessagesTool extends IndexTool
{
    private const int BODY_LENGTH = 200;

    public function __construct(private readonly CurrentActor $current, private readonly OutsiderLabels $outsiders) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function arguments(JsonSchema $schema): array
    {
        return ['inbox' => $schema->string()->description(__('inboxes.mcp.tools.index_messages.inbox'))];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function query(Request $request): Builder
    {
        foreach (Option::fromValue($request->string('inbox')->toString()) as $inboxId) {
            $inbox = Inbox::findById($inboxId)
                ->filter($this->allows(...))
                ->getOrThrow(RecordMissing::of(Inbox::class));

            return $inbox->messages()->getQuery();
        }

        return $this->waitingMessages();
    }

    /**
     * The messages over all chats of the agent it has not read.
     *
     * @return Builder<Message>
     */
    private function waitingMessages(): Builder
    {
        $actor = $this->current->actor();

        return Message::queryUnder(Inbox::query())->inInboxOf($actor)->unreadBy($actor);
    }

    /**
     * The messages the agent has not read, the oldest first, and after them the others, the newest first.
     *
     * @param  Builder<Message>  $query
     * @param  int  $page
     * @param  int  $size
     * @return LengthAwarePaginator<int, Message>
     */
    #[Override]
    protected function pageOf(Builder $query, int $page, int $size): LengthAwarePaginator
    {
        $actor = $this->current->actor();
        $skipped = ($page - 1) * $size;
        $unread = $query->clone()->unreadBy($actor);
        $unreadCount = $unread->count();
        $messages = new Collection();

        if ($unreadCount > $skipped) {
            $messages = $unread->clone()->oldest()->newestNumberFirst()->offset($skipped)->limit($size)->get();
        }

        $remaining = $size - $messages->count();

        if ($remaining > 0) {
            $skippedOthers = max(0, $skipped - $unreadCount);
            $others = $query->clone()->whereNotIn('id', $unread->select('id'))->newestNumberFirst();
            $shownOthers = $others->offset($skippedOthers)->limit($remaining)->get();

            $messages = $messages->concat($shownOthers);
        }

        $total = $query->count();

        return new LengthAwarePaginator($messages, $total, $size, $page);
    }

    /**
     * What says of each message that someone of another journal wrote it; nothing for one of this journal.
     *
     * @param  Collection<int, Message>  $records
     * @return array<string, array{outside?: string}>
     */
    #[Override]
    protected function pageFactsOf(Collection $records): array
    {
        $writerIds = $records->pluck('actor_id')->unique()->values()->all();
        $labels = $this->outsiders->labelsOf($writerIds);
        $data = [];

        foreach ($records as $record) {
            $data[$record->id] = array_filter(['outside' => $labels[$record->actor_id] ?? null], is_string(...));
        }

        return $data;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function itemOf(Model $record): array
    {
        return [
            'inbox' => $record->inbox_id,
            'from' => $record->actor_id,
            'body' => Str::limit($record->body, self::BODY_LENGTH),
            'written' => $record->created_at?->toIso8601String(),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function filterType(): string
    {
        return MessageListFilter::class;
    }
}
