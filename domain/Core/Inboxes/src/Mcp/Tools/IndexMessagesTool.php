<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Mcp\Tools;

use App\Engine\Actors\CurrentActor;
use App\Mcp\IndexTool;
use Domain\Core\Inboxes\Exceptions\InboxRefused;
use Domain\Core\Inboxes\Http\Filters\MessageListFilter;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Message;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

/**
 * @extends IndexTool<Message>
 */
#[Description('inboxes.mcp.tools.index_messages.description')]
final class IndexMessagesTool extends IndexTool
{
    private const int BODY_LENGTH = 200;

    protected string $name = 'messages_index';

    public function __construct(private readonly CurrentActor $current) {}

    #[Override]
    protected function arguments(JsonSchema $schema): array
    {
        return [
            'inbox' => $schema->string()->description(__('inboxes.mcp.tools.index_messages.inbox'))->required(),
        ];
    }

    #[Override]
    protected function query(Request $request): Builder
    {
        $actor = $this->current->actor();
        $inboxId = $request->string('inbox')->toString();
        $refusal = InboxRefused::notMember($inboxId, $actor->getKey());
        $inbox = Inbox::query()->withMember($actor)->whereKey($inboxId)->option()->getOrThrow($refusal);

        return $inbox->messages()->unreadFirstFor($actor)->newestFirst()->getQuery();
    }

    #[Override]
    protected function itemOf(Model $record): array
    {
        return [
            'message' => $record->id,
            'from' => $record->actor_id,
            'body' => Str::limit($record->body, self::BODY_LENGTH),
            'written' => $record->created_at?->toIso8601String(),
        ];
    }

    #[Override]
    protected function filterType(): string
    {
        return MessageListFilter::class;
    }
}
