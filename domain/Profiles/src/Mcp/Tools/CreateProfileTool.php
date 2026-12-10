<?php

declare(strict_types=1);

namespace Domain\Profiles\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Profiles\Commands\CreateProfile\CreateProfileCommand;
use Domain\Profiles\Data\CreateProfileData;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Creates a profile with the next profile number.')]
final class CreateProfileTool extends CommandTool
{
    protected string $name = 'profiles_create';

    /**
     * The arguments the tool takes.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'name' => $schema->string()->description('What the profile is for, in a few words.')->required(),
            'program' => $schema->string()->description('The program the agent runs on: claude or codex.')->required(),
            'model' => $schema->string()->description('The model the agent runs on.')->required(),
            'brief' => $schema->string()->description('The text the agent starts from.')->required(),
        ];
    }

    /**
     * Builds the command that creates the profile.
     */
    protected function commandFor(Request $request, Actor $actor): Command
    {
        $name = $request->string('name')->toString();
        $program = $request->string('program')->toString();
        $model = $request->string('model')->toString();
        $brief = $request->string('brief')->toString();

        $data = CreateProfileData::validateAndCreate([
            'name' => $name,
            'program' => $program,
            'model' => $model,
            'brief' => $brief,
        ]);

        return new CreateProfileCommand($actor->getKey(), $data);
    }
}
