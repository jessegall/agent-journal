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
