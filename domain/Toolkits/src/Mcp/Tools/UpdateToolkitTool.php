<?php

declare(strict_types=1);

namespace Domain\Toolkits\Mcp\Tools;

use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Toolkits\Catalog\ToolkitDrafter;
use Domain\Toolkits\Commands\UpdateToolkitEntry\UpdateToolkitEntryCommand;
use Domain\Toolkits\Mcp\ToolkitSchema;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('toolkits.mcp.tools.update.description')]
final class UpdateToolkitTool extends CommandTool
{
    protected string $name = 'toolkits_update';

    protected string $command = UpdateToolkitEntryCommand::class;

    public function __construct(private readonly ToolkitDrafter $drafter) {}

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'toolkit' => $schema->string()->description(__('toolkits.mcp.tools.update.toolkit'))->required(),
            'version' => $schema->integer()->description(__('toolkits.mcp.tools.update.version'))->required(),
            'name' => $schema->string()->description(__('toolkits.mcp.tools.update.name')),
            'contents' => ToolkitSchema::names($schema, 'toolkits.mcp.tools.update.contents')->required(),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function commandFor(Request $request): Command
    {
        $toolkit = $this->drafter->entryNamed($request->string('toolkit')->toString());
        $contents = $this->drafter->referencesOf(ToolkitSchema::namesIn($request, 'contents'));
        $name = $request->string('name')->trim()->toString() ?: $toolkit->name;
        $data = $this->drafter->change($toolkit, $request->integer('version'), $name, $contents);

        return new UpdateToolkitEntryCommand($toolkit->id, $data);
    }
}
