<?php

declare(strict_types=1);

namespace App\Deprecated\Mcp\Tools;

use App\Deprecated\Actors\Contracts\CurrentActor;
use App\Deprecated\Mcp\Data\NextAction;
use App\Deprecated\Mcp\Data\ToolResult;
use App\Deprecated\Mcp\Support\ContinuationCodec;
use App\Deprecated\Mcp\Support\McpReadContinuation;
use App\Deprecated\Mcp\Support\ToolArgumentSet;
use App\Messages\Contracts\MessageParticipant;
use App\Messages\Contracts\MessageParticipantSource;
use App\Messages\ShownMessage;
use App\Deprecated\Resolvers\Inboxes\InboxResolver;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;
use App\Deprecated\Mcp\Tools\JournalReadTool;

/**
 * inbox_history: the newest messages of one of the agent's inboxes, read or not, newest first, a page at a time
 * further back; reading them here marks nothing read.
 *
 * @deprecated
 */
#[IsReadOnly]
#[Name('inbox_history')]
#[Description('The newest messages of one of your inboxes, read or not, newest first: give the inbox_id of a message you read, and limit (1 to 50, 20 unless given); the continuation a result gave reads the page before it. Marks nothing read.')]
final class InboxHistoryTool extends JournalReadTool
{
    private const int DEFAULT_LIMIT = 20;

    private const int LARGEST_LIMIT = 50;

    public function __construct(

        private readonly CurrentActor $actors,
        private readonly ContinuationCodec $continuations,
        private readonly MessageParticipantSource $participants,

    ) {}

    public function schema(JsonSchema $schema): array
    {
        return [
            'inbox_id' => $this->optionalRecordIdArgument($schema),
            'limit' => $this->wholeNumberArgument($schema, self::LARGEST_LIMIT),
            'continuation' => $schema->string(),
        ];
    }

    protected function read(ToolArgumentSet $arguments): ToolResult
    {
        $cursor = $arguments->continuation();

        $filters = $this->filters($cursor, $arguments);

        $reader = $this->participants->reader($this->actors->actor());

        $messages = $this->messages($filters, $reader);

        $oldest = end($messages);

        if ($this->hasNoOlderMessages($oldest, $messages, $filters)) {
            return ToolResult::succeeded(['messages' => $messages]);
        }

        return ToolResult::succeeded(['messages' => $messages], [new NextAction($this->name(), [
            'continuation' => $this->continuations->issue(new McpReadContinuation(
                $this->name(),
                'messages',
                [...$filters, 'before_number' => $oldest->number],
                0,
            )),
        ])]);
    }

    /**
     * @return array<string, mixed>
     */
    private function filters(string|null $cursor, ToolArgumentSet $arguments): array
    {
        if ($cursor === null) {
            return [
                'inbox_id' => $arguments->ulid('inbox_id'),
                'before_number' => null,
                'limit' => $arguments->positiveIntegerOr('limit', self::DEFAULT_LIMIT, self::LARGEST_LIMIT),
            ];
        }

        return $this->continuations->open($cursor, $this->name(), 'messages')->filters;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return list<ShownMessage>
     */
    private function messages(array $filters, MessageParticipant $reader): array
    {
        $inboxId = $filters['inbox_id'];
        $limit = $filters['limit'];
        $beforeNumber = $filters['before_number'];

        $inbox = InboxResolver::one($inboxId)->resolve();
        $history = $inbox->messageHistoryOf($reader, $limit, $beforeNumber);

        $resources = $history->map->asResource();

        $shown = $resources->map(ShownMessage::of(...))->all();

        return array_values($shown);
    }

    /**
     * @param  array<array-key, mixed>  $messages
     * @param  array<array-key, mixed>  $filters
     *
     * @phpstan-assert-if-false !=false $oldest
     */
    private function hasNoOlderMessages(
        ShownMessage|false $oldest,
        array $messages,
        array $filters,
    ): bool {
        return $oldest === false || count($messages) < $filters['limit'];
    }
}
