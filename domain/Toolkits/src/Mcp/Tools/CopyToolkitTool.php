<?php

declare(strict_types=1);

namespace Domain\Toolkits\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Command;
use App\Mcp\Attributes\RequiresSkill;
use App\Mcp\CommandTool;
use Domain\Toolkits\Catalogue\ToolkitDrafter;
use Domain\Toolkits\Commands\CopyToolkitEntry\CopyToolkitEntryCommand;
use Domain\Toolkits\Data\CopyToolkitEntryData;
use Domain\Toolkits\Models\ToolkitEntry;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('toolkits_copy')]
#[RequiresSkill('toolkits')]
#[Policy(ToolkitEntry::class, Authorize::Read)]
#[Description('toolkits.mcp.tools.copy.description')]
final class CopyToolkitTool extends CommandTool
{
    protected string $command = CopyToolkitEntryCommand::class;

    public function __construct(private readonly ToolkitDrafter $drafter) {}

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'toolkit' => $schema->string()->description(__('toolkits.mcp.tools.copy.toolkit'))->required(),
            'name' => $schema->string()->description(__('toolkits.mcp.tools.copy.name'))->required(),
            'commands' => $schema->object()->description(__('toolkits.mcp.tools.copy.commands')),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function commandFor(Request $request): Command
    {
        $entry = $this->drafter->entryNamed($request->string('toolkit')->toString());

        return new CopyToolkitEntryCommand($entry->id, CopyToolkitEntryData::from($request));
    }
}
