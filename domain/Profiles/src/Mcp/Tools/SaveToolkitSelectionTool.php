<?php

declare(strict_types=1);

namespace Domain\Profiles\Mcp\Tools;

use App\Engine\Bus\Command;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Mcp\CommandTool;
use Domain\Profiles\Commands\SaveToolkitSelection\SaveToolkitSelectionCommand;
use Domain\Profiles\Data\SaveToolkitSelectionData;
use Domain\Profiles\Models\Profile;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('toolkits_save')]
#[Description('profiles.mcp.tools.save.description')]
final class SaveToolkitSelectionTool extends CommandTool
{
    protected string $command = SaveToolkitSelectionCommand::class;

    public function __construct(private readonly RecordTypeRegistry $types) {}

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'profile' => $schema->string()->description(__('profiles.mcp.tools.save.profile'))->required(),
            'version' => $schema->integer()->description(__('profiles.mcp.tools.save.version'))->required(),
            'toolkits' => $schema->array()
                ->items($schema->string())
                ->description(__('profiles.mcp.tools.save.toolkits'))
                ->required(),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function commandFor(Request $request): Command
    {
        $profileId = $this->types->idOf(Profile::class, $request->string('profile')->toString());

        return new SaveToolkitSelectionCommand($profileId, SaveToolkitSelectionData::from($request));
    }
}
