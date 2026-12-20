<?php

declare(strict_types=1);

namespace Domain\Skills\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Skills\Commands\UpdateSkill\UpdateSkillCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('skills_update')]
#[Description('skills.mcp.tools.update.description.changes_a_skill')]
final class UpdateSkillTool extends CommandTool
{
    protected string $command = UpdateSkillCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'skill' => $schema->string()->description(__('skills.mcp.tools.update.skill.description'))->required(),
            'name' => $schema->string()->description(__('skills.mcp.tools.update.name.description')),
            'description' => $schema->string()->description(__('skills.mcp.tools.update.description.when_to_read')),
            'body' => $schema->string()->description(__('skills.mcp.tools.update.body.description')),
            'required' => $schema->boolean()->description(__('skills.mcp.tools.update.required.description')),
        ];
    }
}
