<?php

declare(strict_types=1);

namespace Domain\Profiles\Mcp\Tools;

use App\Engine\Drivers\Accounts\Providers\AccountProviderRegistry;
use App\Mcp\CommandTool;
use Domain\Profiles\Commands\CreateProfile\CreateProfileCommand;
use Domain\Profiles\Mcp\ProfileSchema;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('Creates a profile with the next profile number.')]
final class CreateProfileTool extends CommandTool
{
    protected string $name = 'profiles_create';

    protected string $command = CreateProfileCommand::class;

    public function __construct(private readonly AccountProviderRegistry $providers) {}

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        $start = ProfileSchema::start($schema, $this->providers);

        return [
            'name' => $schema->string()->description('What the profile is for, in a few words.')->required(),
            'program' => $start['program']->required(),
            'model' => $start['model']->required(),
            'effort' => $start['effort'],
            'brief' => $schema->string()->description('The text the agent starts from.')->required(),
            'access' => ProfileSchema::access($schema),
            'requirements' => ProfileSchema::requirements($schema),
        ];
    }
}
