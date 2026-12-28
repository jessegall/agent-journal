<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Engine\Domains\Contracts\Journal;
use App\Mcp\Contracts\ToolExtension;
use Illuminate\Container\Attributes\Scoped;
use Laravel\Mcp\Server\Tool;

/**
 * The tools the domains add for whoever acts, such as those of the plugins of the project, read once in a request.
 */
#[Scoped]
final class AddedTools
{
    /**
     * @var array<string, Tool>
     */
    private array $byName;

    public function __construct(private readonly Journal $journal) {}

    /**
     * The tools by their names; the first of two with one name counts.
     *
     * @return array<string, Tool>
     */
    public function byName(): array
    {
        return $this->byName ??= $this->read();
    }

    /**
     * Reads the tools of every domain that adds some.
     *
     * @return array<string, Tool>
     */
    private function read(): array
    {
        $tools = [];

        foreach ($this->journal->extensions()->implementing(ToolExtension::class)->make() as $extension) {
            foreach ($extension->tools() as $tool) {
                $tools[$tool->name()] ??= $tool;
            }
        }

        return $tools;
    }
}
