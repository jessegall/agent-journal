<?php

declare(strict_types=1);

namespace Domain\Toolkits\Mcp\Tools;

use App\Mcp\Attributes\RequiresSkill;
use App\Mcp\CommandTool;
use Domain\Toolkits\Commands\CreateToolkitEntry\CreateToolkitEntryCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('toolkits_create')]
#[RequiresSkill('toolkits')]
#[Description('toolkits.mcp.tools.create.description')]
final class CreateToolkitTool extends CommandTool
{
    protected string $command = CreateToolkitEntryCommand::class;

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'name' => $schema->string()->description(__('toolkits.mcp.tools.create.name'))->required(),
            'contents' => $schema->array()
                ->items($schema->string())
                ->description(__('toolkits.mcp.tools.create.contents'))
                ->required(),
        ];
    }
}
