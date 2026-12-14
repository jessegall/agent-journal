<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DomainRegistry;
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
use PhpOption\Option;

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
    private const array ENGINE_TOOLS = [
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
        $names = array_map(self::nameOf(...), self::toolClasses());

        sort($names);

        return $names;
    }

    /**
     * The tool an agent calls by the name; none for a name no tool has.
     *
     * @param  string  $name
     * @return Option<Tool>
     */
    public static function toolNamed(string $name): Option
    {
        $class = array_find(self::toolClasses(), static fn (string $tool): bool => self::nameOf($tool) === $name);

        return Option::fromValue($class)->map(Container::getInstance()->make(...));
    }

    /**
     * The name an agent calls the tool by.
     *
     * @param  class-string<Tool>  $tool
     * @return string
     */
    private static function nameOf(string $tool): string
    {
        return Container::getInstance()->make($tool)->name();
    }

    /**
     * Gives the engine's tools and the tools of every domain.
     *
     * @return list<class-string<Tool>>
     */
    private static function toolClasses(): array
    {
        $tools = Container::getInstance()->make(DomainRegistry::class)->classesOf(
            Domain::class,
            static fn (Domain $domain): array => $domain->mcpTools(),
        );

        return array_merge(self::ENGINE_TOOLS, $tools);
    }
}
