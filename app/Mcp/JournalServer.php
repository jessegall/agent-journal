<?php

declare(strict_types=1);

namespace App\Mcp;

use Illuminate\Container\Container;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\ServerContext;
use Laravel\Mcp\Server\Tool;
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
     * Gives the engine's tools and the tools of every domain.
     *
     * @return list<class-string<Tool>>
     */
    private static function toolClasses(): array
    {
        return Container::getInstance()->make(ToolIndex::class)->classes();
    }
}
