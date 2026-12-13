<?php

declare(strict_types=1);

namespace Domain\Skills\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Skills\Commands\ReadSkill\ReadSkillCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('skills.mcp.tools.read.description')]
final class ReadSkillTool extends CommandTool
{
    protected string $name = 'skills_read';

    protected string $command = ReadSkillCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'skill' => $schema->string()->description(__('skills.mcp.tools.read.skill.description'))->required(),
        ];
    }
}
