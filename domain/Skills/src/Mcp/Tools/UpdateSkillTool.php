<?php

declare(strict_types=1);

namespace Domain\Skills\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Skills\Commands\UpdateSkill\UpdateSkillCommand;
use Domain\Skills\Data\UpdateSkillData;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Changes a skill; what is left out stays.')]
final class UpdateSkillTool extends CommandTool
{
    protected string $name = 'skills_update';

    /**
     * The arguments the tool takes.
     */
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

    /**
     * Builds the command that updates the skill.
     */
    protected function commandFor(Request $request, Actor $actor): Command
    {
        $changes = $request->only(['name', 'description', 'body', 'required']);
        $data = UpdateSkillData::validateAndCreate($changes);

        return new UpdateSkillCommand($actor->getKey(), $request->string('skill')->toString(), $data);
    }
}
