<?php

declare(strict_types=1);

namespace Domain\Skills\Mcp\Tools;

use App\Mcp\CommandTool;
use App\Mcp\TriggerRowsSchema;
use Domain\Skills\Commands\CreateSkill\CreateSkillCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('skills_create')]
#[Description('skills.mcp.tools.create.description.creates_a_skill')]
final class CreateSkillTool extends CommandTool
{
    protected string $command = CreateSkillCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'name' => $schema->string()->description(__('skills.mcp.tools.create.name.description'))->required(),
            'description' => $schema->string()
                ->description(__('skills.mcp.tools.create.description.when_to_read'))
                ->required(),
            'body' => $schema->string()->description(__('skills.mcp.tools.create.body.description'))->required(),
            'triggers' => app(TriggerRowsSchema::class)->of($schema)
                ->description(__('skills.mcp.tools.create.triggers.description')),
        ];
    }
}
