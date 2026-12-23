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
    protected string $version = '6.0.0';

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
     * Gives the server's context with the tools of every domain.
     */
    #[Override]
    public function createContext(): ServerContext
    {
        $this->tools = self::toolClasses();

        return parent::createContext();
    }

    /**
     * Answers the request; the answer of a tool also says that the list of tools changed, when the session read another.
     *
     * @return iterable<JsonRpcResponse>|JsonRpcResponse
     */
    #[Override]
    protected function runMethodHandle(JsonRpcRequest $request, ServerContext $context): iterable|JsonRpcResponse
    {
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

    /**
     * Gives the engine's tools and the tools of every domain.
     *
     * @return list<class-string<Tool>>
     */
    private static function toolClasses(): array
    {
        return Container::getInstance()->make(ToolIndex::class)->classes();
    }
}
