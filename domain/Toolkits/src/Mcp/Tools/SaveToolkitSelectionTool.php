<?php

declare(strict_types=1);

namespace Domain\Toolkits\Mcp\Tools;

use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\ProfilesApi;
use Domain\Toolkits\Catalog\ToolkitDrafter;
use Domain\Toolkits\Commands\SaveToolkitSelection\SaveToolkitSelectionCommand;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Mcp\ToolkitSchema;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('toolkits.mcp.tools.save.description')]
final class SaveToolkitSelectionTool extends CommandTool
{
    protected string $name = 'toolkits_save';

    protected string $command = SaveToolkitSelectionCommand::class;

    public function __construct(
        private readonly ProfilesApi $profiles,
        private readonly ToolkitDrafter $drafter,
    ) {}

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'profile' => $schema->string()->description(__('toolkits.mcp.tools.save.profile'))->required(),
            'version' => $schema->integer()->description(__('toolkits.mcp.tools.save.version'))->required(),
            'toolkits' => ToolkitSchema::names($schema, 'toolkits.mcp.tools.save.toolkits')->required(),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function commandFor(Request $request): Command
    {
        $profileId = $this->recordIdIn($request, 'profile', Profile::class);
        $profile = $this->profiles->find($profileId)->getOrThrow(ToolkitRefused::profileUnavailable());
        $toolkits = $this->drafter->referencesOf(ToolkitSchema::namesIn($request, 'toolkits'));
        $data = $this->drafter->selection($profile->asResource(), $request->integer('version'), $toolkits);

        return new SaveToolkitSelectionCommand($profileId, $data);
    }
}
