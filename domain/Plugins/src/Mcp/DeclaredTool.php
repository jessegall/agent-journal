<?php

declare(strict_types=1);

namespace Domain\Plugins\Mcp;

use App\Engine\Bus\Exceptions\DomainRefusal;
use Domain\Plugins\Dto\PluginToolDescription;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Plugins\Support\PluginToolRunner;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Tool;
use Override;

/**
 * A tool as a plugin of the project declares it, which an agent calls like any other of the journal.
 */
final class DeclaredTool extends Tool
{
    private function __construct(
        private readonly ProjectPlugin $plugin,
        private readonly PluginToolDescription $declared,
    ) {}

    /**
     * The tool of the project's plugin.
     */
    public static function of(ProjectPlugin $plugin, PluginToolDescription $declared): self
    {
        return new self($plugin, $declared);
    }

    /**
     * Runs the tool with the fields the agent gave.
     */
    public function handle(Request $request, PluginToolRunner $runner): Response
    {
        try {
            return $runner->run($this->plugin, $this->declared, $request->all());
        } catch (DomainRefusal $refusal) {
            return Response::error($refusal->getMessage());
        }
    }

    /**
     * The name an agent calls it by: the key of the plugin and the id of the tool.
     */
    #[Override]
    public function name(): string
    {
        return $this->declared->name;
    }

    /**
     * What the tool is called.
     */
    #[Override]
    public function title(): string
    {
        return $this->declared->title;
    }

    /**
     * What the tool does, as the plugin says it.
     */
    #[Override]
    public function description(): string
    {
        return $this->declared->description;
    }

    /**
     * The tool as an agent reads it, with the fields the plugin declares.
     *
     * @return array<string, mixed>
     */
    #[Override]
    public function toArray(): array
    {
        $input = $this->declared->input;
        $properties = $input['properties'] ?? [];

        return [
            ...parent::toArray(),
            'inputSchema' => [
                ...$input,
                'properties' => $properties === [] ? (object) [] : $properties,
            ],
        ];
    }
}
