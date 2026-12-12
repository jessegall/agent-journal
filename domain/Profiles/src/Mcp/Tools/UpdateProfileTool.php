<?php

declare(strict_types=1);

namespace Domain\Profiles\Mcp\Tools;

use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Profiles\Commands\UpdateProfile\UpdateProfileCommand;
use Domain\Profiles\Data\UpdateProfileData;
use Domain\Profiles\Mcp\ProfileSchema;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Changes a profile; what is left out stays.')]
final class UpdateProfileTool extends CommandTool
{
    protected string $name = 'profiles_update';

    /**
     * The arguments the tool takes.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'profile' => $schema->string()->description('The id of the profile.')->required(),
            'name' => $schema->string()->description('What the profile is for, in a few words.'),
            'program' => $schema->string()->description('The program the agent runs on: claude or codex.'),
            'model' => $schema->string()->description('The model the agent runs on.'),
            'brief' => $schema->string()->description('The text the agent starts from.'),
            'access' => ProfileSchema::access($schema),
            'requirements' => ProfileSchema::requirements($schema),
        ];
    }

    /**
     * Builds the command that updates the profile.
     */
    protected function commandFor(Request $request): Command
    {
        $data = UpdateProfileData::from($request);

        return new UpdateProfileCommand($request->string('profile')->toString(), $data);
    }
}
