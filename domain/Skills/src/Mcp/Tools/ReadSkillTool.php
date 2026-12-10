<?php

declare(strict_types=1);

namespace Domain\Skills\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Skills\Commands\ReadSkill\ReadSkillCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Opens a skill and gives back its instructions, which records you as its reader.')]
final class ReadSkillTool extends CommandTool
{
    protected string $name = 'skills_read';

    /**
     * The arguments the tool takes.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'skill' => $schema->string()->description('The id of the skill.')->required(),
        ];
    }

    /**
     * Builds the command that records the actor as a reader of the skill.
     */
    protected function commandFor(Request $request, Actor $actor): Command
    {
        return new ReadSkillCommand($actor->getKey(), $request->string('skill')->toString());
    }
}
