<?php

declare(strict_types=1);

namespace Domain\Skills\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Skills\Commands\DeleteSkill\DeleteSkillCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('skills_delete')]
#[Description('skills.mcp.tools.delete.description')]
final class DeleteSkillTool extends CommandTool
{
    protected string $command = DeleteSkillCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return ['skill' => $schema->string()->description(__('skills.mcp.tools.delete.skill.description'))->required()];
    }
}
