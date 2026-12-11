<?php

declare(strict_types=1);

namespace Domain\Skills\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Skills\Commands\CreateSkill\CreateSkillCommand;
use Domain\Skills\Data\CreateSkillData;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Creates a skill with the next skill number.')]
final class CreateSkillTool extends CommandTool
{
    protected string $name = 'skills_create';

    /**
     * The arguments the tool takes.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'name' => $schema->string()->description('The skill\'s short name.')->required(),
            'description' => $schema->string()->description('When to read it, in one line.')->required(),
            'body' => $schema->string()->description('The instructions, in Markdown.')->required(),
            'required' => $schema->boolean()->description('Whether every agent must read it before it uses its writing tools.'),
        ];
    }

    /**
     * Builds the command that creates the skill.
     */
    protected function commandFor(Request $request, Actor $actor): Command
    {
        $name = $request->string('name')->toString();
        $description = $request->string('description')->toString();
        $body = $request->string('body')->toString();
        $isRequired = $request->boolean('required');

        $data = CreateSkillData::validateAndCreate([
            'name' => $name,
            'description' => $description,
            'body' => $body,
            'isRequired' => $isRequired,
        ]);

        return new CreateSkillCommand($actor->getKey(), $data);
    }
}
