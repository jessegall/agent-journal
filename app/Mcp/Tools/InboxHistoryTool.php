<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Actors\Contracts\CurrentActor;
use App\Mcp\Data\NextAction;
use App\Mcp\Data\ToolResult;
use App\Mcp\Support\ContinuationCodec;
use App\Mcp\Support\McpReadContinuation;
use App\Mcp\Support\ToolArguments;
use App\Messages\Contracts\MessageParticipant;
use App\Messages\Message\MessageParticipants;
use App\Messages\Models\Message;
use App\Messages\ShownMessage;
use App\Resolvers\Messages\MessageResolver;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Attributes\Resolver;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

/**
 * inbox_history: the newest messages of one of the agent's inboxes, read or not, newest first, a page at a time
 * further back; reading them here marks nothing read.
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
        private readonly MessageParticipants $participants,
        #[Resolver]
        private readonly MessageResolver $messageResolver,
    ) {}

    public function schema(JsonSchema $schema): array
    {
        return [
            'inbox_id' => $this->optionalRecordIdArgument($schema),
            'limit' => $this->wholeNumberArgument($schema, self::LARGEST_LIMIT),
            'continuation' => $schema->string(),
        ];
    }

    protected function read(ToolArguments $arguments): ToolResult
    {
        $cursor = $arguments->continuation();

        $filters = $this->filters($cursor, $arguments);

        $reader = $this->participants->reader($this->actors->actor());

        $messages = $this->messages($filters, $reader);

        $oldest = end($messages);

        if ($oldest === false || count($messages) < $filters['limit']) {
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
    private function filters(string|null $cursor, ToolArguments $arguments): array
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

        $history = $this->messageResolver->withScope(
            fn (JournalBuilder $query) => $this->historyPage($query, $reader, $inboxId, $limit, $beforeNumber),
        );

        return array_values($history->many()->resolve()->map(ShownMessage::of(...))->all());
    }

    /**
     * The reader's history of the inbox, newest first up to the limit, below the message number when one is given.
     *
     * @param  JournalBuilder<Message>  $query
     * @return JournalBuilder<Message>
     */
    private function historyPage(
        JournalBuilder $query,
        MessageParticipant $reader,
        string $inboxId,
        int $limit,
        int|null $beforeNumber,
    ): JournalBuilder {
        $query->historyOf($reader, $inboxId)->limit($limit);

        if ($beforeNumber !== null) {
            $query->numberedBelow($beforeNumber);
        }

        return $query;
    }
}
