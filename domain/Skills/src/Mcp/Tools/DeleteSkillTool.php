<?php

declare(strict_types=1);

namespace Domain\Skills\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Skills\Commands\DeleteSkill\DeleteSkillCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Deletes a skill.')]
final class DeleteSkillTool extends CommandTool
{
    protected string $name = 'skills_delete';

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
     * Builds the command that deletes the skill.
     */
    protected function commandFor(Request $request, Actor $actor): Command
    {
        return new DeleteSkillCommand($actor->getKey(), $request->string('skill')->toString());
    }
}
