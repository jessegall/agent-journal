<?php

declare(strict_types=1);

namespace Domain\Profiles\Mcp\Tools;

use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Mcp\CommandTool;
use Domain\Profiles\Commands\UpdateProfile\UpdateProfileCommand;
use Domain\Profiles\Mcp\ProfileSchema;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('profiles_update')]
#[Description('profiles.mcp.tools.update.description')]
final class UpdateProfileTool extends CommandTool
{
    protected string $command = UpdateProfileCommand::class;

    public function __construct(private readonly AccountProviderRegistry $providers) {}

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'profile' => $schema->string()
                ->description(__('profiles.mcp.tools.update.profile.description'))
                ->required(),
            'name' => $schema->string()->description(__('profiles.mcp.tools.update.name.description')),
            ...ProfileSchema::start($schema, $this->providers),
            'brief' => $schema->string()->description(__('profiles.mcp.tools.update.brief.description')),
            'toolkitImageId' => ProfileSchema::image($schema),
            'access' => ProfileSchema::access($schema),
            'requirements' => ProfileSchema::requirements($schema),
        ];
    }
}
