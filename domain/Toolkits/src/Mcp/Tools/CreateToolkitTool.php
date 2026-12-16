<?php

declare(strict_types=1);

namespace Domain\Toolkits\Mcp\Tools;

use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Toolkits\Catalog\ToolkitDrafter;
use Domain\Toolkits\Commands\CreateToolkitEntry\CreateToolkitEntryCommand;
use Domain\Toolkits\Mcp\ToolkitSchema;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('toolkits.mcp.tools.create.description')]
final class CreateToolkitTool extends CommandTool
{
    protected string $name = 'toolkits_create';

    protected string $command = CreateToolkitEntryCommand::class;

    public function __construct(private readonly ToolkitDrafter $drafter) {}

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'name' => $schema->string()->description(__('toolkits.mcp.tools.create.name'))->required(),
            'contents' => ToolkitSchema::names($schema, 'toolkits.mcp.tools.create.contents')->required(),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function commandFor(Request $request): Command
    {
        $contents = $this->drafter->referencesOf(ToolkitSchema::namesIn($request, 'contents'));
        $name = $request->string('name')->trim()->toString();

        return new CreateToolkitEntryCommand($this->drafter->creation($name, $contents));
    }
}
