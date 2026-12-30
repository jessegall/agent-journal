<?php

declare(strict_types=1);

namespace App\Mcp;

use Illuminate\Container\Container;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\ServerContext;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Transport\JsonRpcRequest;
use Laravel\Mcp\Transport\JsonRpcResponse;
use Override;

/**
 * The journal's MCP server: every tool the listed domains name.
 */
final class JournalServer extends Server
{
    /**
     * More tools than the journal ever has, so an agent gets all of them in one request as it starts.
     */
    private const int TOOLS_LIMIT = 1_000;

    protected string $version = '6.0.0';

    /**
     * What the server has: tools alone. A driver asks at each start for a list of all else a server names here.
     */
    protected array $capabilities = [self::CAPABILITY_TOOLS => ['listChanged' => true]];

    public int $maxPaginationLength = self::TOOLS_LIMIT;

    public int $defaultPaginationLength = self::TOOLS_LIMIT;

    /**
     * Gives the server its name and the line an agent reads about it.
     */
    #[Override]
    protected function boot(): void
    {
        $this->name = __('core.mcp.journal_server.name');
        $this->instructions = __('core.mcp.journal_server.instructions');

        $this->addMethod('tools/call', CallJournalTool::class);
        $this->addMethod('tools/list', ListJournalTools::class);
    }

    /**
     * Gives the server's context with the engine's tools and those of every domain.
     */
    #[Override]
    public function createContext(): ServerContext
    {
        $this->tools = Container::getInstance()->make(ToolIndex::class)->classes();

        return parent::createContext();
    }

    /**
     * Whether the request calls a tool a domain adds for the actor.
     */
    private static function needsAddedTools(JsonRpcRequest $request, ToolIndex $index): bool
    {
        $name = $request->get('name');

        return $request->method === 'tools/call' && is_string($name) && $index->classNamed($name)->isEmpty();
    }

    /**
     * Answers the request; the answer of a tool also says that the list of tools changed, when the session read another.
     *
     * @return iterable<JsonRpcResponse>|JsonRpcResponse
     */
    #[Override]
    protected function runMethodHandle(JsonRpcRequest $request, ServerContext $context): iterable|JsonRpcResponse
    {
        $index = Container::getInstance()->make(ToolIndex::class);

        $served = $context;

        if (self::needsAddedTools($request, $index)) {
            $this->tools = [...$index->classes(), ...$index->added()];

            $served = parent::createContext();
        }

        $response = parent::runMethodHandle($request, $served);
        $notice = Container::getInstance()->make(ToolListNotice::class);

        if ($request->method === 'tools/list') {
            $notice->rememberRead();
        }

        if ($request->method !== 'tools/call' || ! $notice->isDue()) {
            return $response;
        }

        $answers = is_iterable($response) ? $response : [$response];

        return [JsonRpcResponse::notification(ToolListNotice::METHOD, []), ...$answers];
    }
}
