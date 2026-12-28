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
        $this->addCapability(self::CAPABILITY_TOOLS.'.listChanged');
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
     * Whether the request is about more than one of the journal's own tools: the list of all, or a tool a domain adds for
     * the actor.
     */
    private static function needsAddedTools(JsonRpcRequest $request, ToolIndex $index): bool
    {
        if ($request->method === 'tools/list') {
            return true;
        }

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

        if (self::needsAddedTools($request, $index)) {
            $this->tools = [...$index->classes(), ...$index->added()];

            $context = parent::createContext();
        }

        $response = parent::runMethodHandle($request, $context);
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
