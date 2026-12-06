<?php

declare(strict_types=1);

namespace App\Mcp\Support;

use App\Access\Contracts\OperationRepository;
use App\Access\Exceptions\OperationUnavailable;
use App\Mcp\Data\NextAction;
use App\Mcp\Data\ToolResult;
use App\Support\RecordedWrite;

/**
 * The caller's write under a request key as operations_read and its resource give it: where it stands, its refusal or
 * result, and up to 20 outcomes per page, each page read again for the calling session. A key this session
 * never wrote under, or whose write rolled back, reads as unknown.
 */
final readonly class McpOperationReader
{
    public const string TOOL = 'operations_read';

    public const int OUTCOMES_PER_PAGE = 20;

    private const string UNKNOWN = 'unknown';

    public function __construct(
        private OperationRepository $operations,
        private McpReadContinuationCodec $continuations,
        private ResultBudget $budget,
    ) {}

    public function read(string $requestKey, string|null $cursor): ToolResult
    {
        $offset = $this->offset($cursor, $requestKey);

        try {
            $operation = $this->operations->operation($requestKey);
        } catch (OperationUnavailable) {
            return ToolResult::succeeded(['request_key' => $requestKey, 'state' => self::UNKNOWN], []);
        }

        return $this->page($operation, $offset);
    }

    private function page(RecordedWrite $operation, int $offset): ToolResult
    {
        $receiptFields = is_array($operation->commandReply)
            ? $operation->commandReply
            : ['value' => $operation->commandReply];

        $outcomes = $this->outcomes($receiptFields);
        unset($receiptFields['outcomes']);

        $pageFields = [
            'request_key' => $operation->requestKey,
            'command' => $operation->command,
            'state' => $operation->status->value,
            'refusal' => $operation->refusalCode === null ? null : [
                'code' => $operation->refusalCode->value,
                'message' => $operation->refusalMessage,
            ],
            'result' => $receiptFields,
            'outcome_count' => count($outcomes),
            'outcome_offset' => $offset,
            'outcomes' => [],
        ];

        foreach (array_slice($outcomes, $offset, self::OUTCOMES_PER_PAGE) as $outcome) {
            $page = [
                ...$pageFields['outcomes'],
                $outcome,
            ];

            if ($pageFields['outcomes'] !== [] && ! $this->budget->doesPayloadFit([
                ...$pageFields,
                'outcomes' => $page,
            ])) {
                break;
            }

            $pageFields['outcomes'] = $page;
        }

        $next = $offset + count($pageFields['outcomes']);

        $nextActions = $this->nextActions($next, $outcomes, $operation);

        return ToolResult::succeeded($pageFields, $nextActions);
    }

    private function offset(string|null $cursor, string $requestKey): int
    {
        if ($cursor === null) {
            return 0;
        }

        return $this->continuations->open($cursor, self::TOOL, $requestKey)->offset;
    }

    /**
     * @param  array<mixed>  $receiptFields
     * @return list<mixed>
     */
    private function outcomes(array $receiptFields): array
    {
        if (! is_array($receiptFields['outcomes'] ?? null)) {
            return [];
        }

        return array_values($receiptFields['outcomes']);
    }

    /**
     * @param  list<mixed>  $outcomes
     * @return array{}|array{NextAction}
     */
    private function nextActions(int $next, array $outcomes, RecordedWrite $operation): array
    {
        if ($next >= count($outcomes)) {
            return [];
        }

        return [new NextAction(self::TOOL, [
            'request_key' => $operation->requestKey,
            'continuation' => $this->continuations->issue(
                new McpReadContinuation(self::TOOL, $operation->requestKey, [], $next),
            ),
        ])];
    }
}
