<?php

declare(strict_types=1);

namespace Domain\Profiles\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Profiles\Commands\DeleteProfile\DeleteProfileCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Deletes a profile.')]
final class DeleteProfileTool extends CommandTool
{
    protected string $name = 'profiles_delete';

    /**
     * The arguments the tool takes.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'profile' => $schema->string()->description('The id of the profile.')->required(),
        ];
    }

    /**
     * Builds the command that deletes the profile.
     */
    protected function commandFor(Request $request, Actor $actor): Command
    {
        return new DeleteProfileCommand($actor->getKey(), $request->string('profile')->toString());
    }
}
