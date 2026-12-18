<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Engine\Drivers\JournalTool;
use App\Engine\Options\Option;
use App\Mcp\Tools\CreateLinkTool;
use App\Mcp\Tools\DeleteLinkTool;
use App\Mcp\Tools\LearnShellClassificationTool;
use App\Mcp\Tools\ReadProcessTool;
use App\Mcp\Tools\ResetSettingTool;
use App\Mcp\Tools\SearchTool;
use App\Mcp\Tools\StartProcessTool;
use App\Mcp\Tools\StopProcessTool;
use App\Mcp\Tools\UpdateSettingTool;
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
    /**
     * The tools of the engine's own commands, beside the domains' tools.
     *
     * @var list<class-string<Tool>>
     */
    public const array ENGINE_TOOLS = [
        CreateLinkTool::class,
        LearnShellClassificationTool::class,
        DeleteLinkTool::class,
        SearchTool::class,
        UpdateSettingTool::class,
        ResetSettingTool::class,
        StartProcessTool::class,
        ReadProcessTool::class,
        StopProcessTool::class,
    ];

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
     * The name of every tool the server offers, in the order of the alphabet.
     *
     * @return list<string>
     */
    public static function toolNames(): array
    {
        return Container::getInstance()->make(ToolIndex::class)->names();
    }

    /**
     * The tool an agent calls by the name, with or without the journal's prefix; none for a name no tool has.
     *
     * @param  string  $toolName
     * @return Option<Tool>
     */
    public static function toolNamed(string $toolName): Option
    {
        $container = Container::getInstance();

        $toolClass = $container->make(ToolIndex::class)->classNamed(JournalTool::nameOf($toolName));

        return $toolClass->map($container->make(...));
    }

    /**
     * Gives the engine's tools and the tools of every domain.
     *
     * @return list<class-string<Tool>>
     */
    private static function toolClasses(): array
    {
        return array_keys(Container::getInstance()->make(ToolIndex::class)->owners());
    }
}
