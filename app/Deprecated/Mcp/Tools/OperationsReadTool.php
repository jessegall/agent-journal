<?php

declare(strict_types=1);

namespace App\Deprecated\Mcp\Tools;

use App\Deprecated\Bus\RequestKey;
use App\Deprecated\Mcp\Data\ToolResult;
use App\Deprecated\Mcp\Support\OperationReadResult;
use App\Deprecated\Mcp\Support\ToolArgumentSet;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;
use App\Deprecated\Mcp\Tools\JournalReadTool;

/**
 * operations_read: what became of your write under a request_key, with its outcomes page by page.
 *
 * @deprecated
 */
#[IsReadOnly]
#[Name('operations_read')]
#[Description('What became of your write sent with a request_key: completed with its result, refused with the refusal, or unknown when it never ran. Send request_key with the continuation to read more outcomes.')]
final class OperationsReadTool extends JournalReadTool
{
    protected array|null $meta = ['anthropic/alwaysLoad' => true];

    public function __construct(private readonly OperationReadResult $operations) {}

    public function schema(JsonSchema $schema): array
    {
        return [
            'request_key' => $schema->string()->max(RequestKey::LONGEST)->required(),
            'continuation' => $schema->string(),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return [
            'status' => $schema->string()->required(),
            'request_key' => $schema->string()->required(),
            'state' => $schema->string()->enum(['completed', 'refused', 'taken', 'unknown'])->required(),
            'next_actions' => $schema->array()->required(),
        ];
    }

    protected function read(ToolArgumentSet $arguments): ToolResult
    {
        return $this->operations->read($arguments->text('request_key'), $arguments->continuation());
    }
}
