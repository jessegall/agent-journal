<?php

declare(strict_types=1);

namespace Domain\Toolkits\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Command;
use App\Mcp\Attributes\RequiresSkill;
use App\Mcp\CommandTool;
use Domain\Toolkits\Catalogue\ToolkitDrafter;
use Domain\Toolkits\Commands\UpdateToolkitEntry\UpdateToolkitEntryCommand;
use Domain\Toolkits\Data\UpdateToolkitEntryData;
use Domain\Toolkits\Models\ToolkitEntry;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('toolkits_update')]
#[RequiresSkill('toolkits')]
#[Policy(ToolkitEntry::class, Authorize::Update)]
#[Description('toolkits.mcp.tools.update.description')]
final class UpdateToolkitTool extends CommandTool
{
    protected string $command = UpdateToolkitEntryCommand::class;

    public function __construct(private readonly ToolkitDrafter $drafter) {}

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'toolkit' => $schema->string()->description(__('toolkits.mcp.tools.update.toolkit'))->required(),
            'version' => $schema->integer()->description(__('toolkits.mcp.tools.update.version'))->required(),
            'name' => $schema->string()->description(__('toolkits.mcp.tools.update.name')),
            'contents' => $schema->array()
                ->items($schema->string())
                ->description(__('toolkits.mcp.tools.update.contents'))
                ->required(),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function commandFor(Request $request): Command
    {
        $toolkit = $this->drafter->entryNamed($request->string('toolkit')->toString());

        return new UpdateToolkitEntryCommand($toolkit->id, UpdateToolkitEntryData::from($request));
    }
}
