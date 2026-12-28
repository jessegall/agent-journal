<?php

declare(strict_types=1);

namespace App\Mcp;

use Illuminate\Contracts\Container\Container;
use Laravel\Mcp\Server\Contracts\Method;
use Laravel\Mcp\Server\ServerContext;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Transport\JsonRpcRequest;
use Laravel\Mcp\Transport\JsonRpcResponse;
use Override;

/**
 * Gives an agent the list of the tools it may use, all in one page: those of the journal, which each worker works out
 * once, and those a domain adds for it.
 */
final readonly class ListJournalTools implements Method
{
    public function __construct(
        private ListedToolRegistry $listed,
        private ToolIndex $index,
        private Container $container,
    ) {}

    #[Override]
    public function handle(JsonRpcRequest $request, ServerContext $context): JsonRpcResponse
    {
        $tools = [];

        foreach ($this->index->classes() as $class) {
            array_push($tools, ...$this->listed->listedAs($class, $this->container));
        }

        $added = array_map(static fn (Tool $tool): array => $tool->toArray(), $this->index->added());

        return JsonRpcResponse::result($request->id, ['tools' => [...$tools, ...$added]]);
    }
}
