<?php

declare(strict_types=1);

namespace Domain\Skills\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Skills\Commands\UpdateSkill\UpdateSkillCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('Changes a skill; what is left out stays.')]
final class UpdateSkillTool extends CommandTool
{
    protected string $name = 'skills_update';

    protected string $command = UpdateSkillCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'skill' => $schema->string()->description('The id of the skill.')->required(),
            'name' => $schema->string()->description('The skill\'s short name.'),
            'description' => $schema->string()->description('When to read it, in one line.'),
            'body' => $schema->string()->description('The instructions, in Markdown.'),
            'required' => $schema->boolean()->description('Whether every agent must read it before it uses its writing tools.'),
        ];
    }
}
