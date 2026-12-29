<?php

declare(strict_types=1);

namespace Domain\Profiles\Mcp\Tools;

use App\Engine\Drivers\Accounts\PresentProviders;
use App\Mcp\Attributes\RequiresSkill;
use App\Mcp\CommandTool;
use Domain\Profiles\Commands\CreateProfile\CreateProfileCommand;
use Domain\Profiles\Mcp\ProfileSchema;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('profiles_create')]
#[RequiresSkill('profiles')]
#[Description('profiles.mcp.tools.create.description')]
final class CreateProfileTool extends CommandTool
{
    protected string $command = CreateProfileCommand::class;

    public function __construct(private readonly PresentProviders $providers) {}

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        $start = ProfileSchema::start($schema, $this->providers->named());

        return [
            'name' => $schema->string()->description(__('profiles.mcp.tools.create.name.description'))->required(),
            'description' => $schema->string()->description(__('profiles.mcp.schema.description')),
            'driver' => $start['driver']->required(),
            'model' => $start['model']->required(),
            'effort' => $start['effort'],
            'choices' => ProfileSchema::choices($schema, $this->providers->named()),
            'brief' => $schema->string()->description(__('profiles.mcp.tools.create.brief.description'))->required(),
            'toolkitImageId' => ProfileSchema::image($schema),
            'access' => ProfileSchema::access($schema),
            'reason' => ProfileSchema::reason($schema),
            'requirements' => ProfileSchema::requirements($schema),
            'skillIds' => $schema->array()->items($schema->string())->description(__('profiles.mcp.schema.skills')),
        ];
    }
}
