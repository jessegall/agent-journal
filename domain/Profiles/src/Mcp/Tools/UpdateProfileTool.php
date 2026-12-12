<?php

declare(strict_types=1);

namespace Domain\Profiles\Mcp\Tools;

use App\Engine\Bus\Command;
use App\Engine\Drivers\Accounts\Providers\AccountProviderRegistry;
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

    public function __construct(private readonly AccountProviderRegistry $providers) {}

    /**
     * The arguments the tool takes.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'profile' => $schema->string()->description('The id of the profile.')->required(),
            'name' => $schema->string()->description('What the profile is for, in a few words.'),
            ...ProfileSchema::start($schema, $this->providers),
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
