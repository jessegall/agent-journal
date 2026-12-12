<?php

declare(strict_types=1);

namespace Domain\Skills\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Skills\Commands\CreateSkill\CreateSkillCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('Creates a skill with the next skill number.')]
final class CreateSkillTool extends CommandTool
{
    protected string $name = 'skills_create';

    protected string $command = CreateSkillCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'name' => $schema->string()->description('The skill\'s short name.')->required(),
            'description' => $schema->string()->description('When to read it, in one line.')->required(),
            'body' => $schema->string()->description('The instructions, in Markdown.')->required(),
            'required' => $schema->boolean()->description('Whether every agent must read it before it uses its writing tools.'),
        ];
    }
}
