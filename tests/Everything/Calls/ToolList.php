<?php

declare(strict_types=1);

namespace Tests\Everything\Calls;

use App\Engine\Drivers\Contracts\ToolIndex;

/**
 * Every tool of the journal, as its MCP server names them.
 */
final class ToolList
{
    /**
     * The tools that refuse everyone but an owner of the journal, who calls them from a program of their own.
     */
    private const array OF_OWNER = [
        'plugin_checks_create',
        'plugin_checks_read',
        'plugin_files_index',
        'plugin_releases_approve',
        'plugin_releases_create',
        'plugin_releases_read',
        'plugin_sources_index',
        'project_plugin_access_update',
        'project_plugin_settings_update',
        'project_plugins_compare',
        'project_plugins_restore',
        'project_plugins_update',
    ];

    /**
     * Who calls the tool: the agent of the central chat, or the signed-in owner for a tool only an owner may use.
     */
    public static function callerOf(string $name): Caller
    {
        return in_array($name, self::OF_OWNER, true) ? Caller::User : Caller::Agent;
    }

    /**
     * The tools, each by its name.
     *
     * @return iterable<string, array{string}>
     */
    public static function all(): iterable
    {
        $app = ListedJournal::app();

        foreach ($app->make(ToolIndex::class)->names() as $name) {
            yield $name => [$name];
        }
    }
}
