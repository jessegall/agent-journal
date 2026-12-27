<?php

declare(strict_types=1);

namespace Domain\Toolkits\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Command;
use App\Mcp\Attributes\RequiresSkill;
use App\Mcp\CommandTool;
use Domain\Toolkits\Catalogue\ToolkitDrafter;
use Domain\Toolkits\Commands\ArchiveToolkitEntry\ArchiveToolkitEntryCommand;
use Domain\Toolkits\Data\ToolkitVersionData;
use Domain\Toolkits\Models\ToolkitEntry;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('toolkits_archive')]
#[RequiresSkill('toolkits')]
#[Policy(ToolkitEntry::class, Authorize::Delete)]
#[Description('toolkits.mcp.tools.archive.description')]
final class ArchiveToolkitTool extends CommandTool
{
    protected string $command = ArchiveToolkitEntryCommand::class;

    public function __construct(private readonly ToolkitDrafter $drafter) {}

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'toolkit' => $schema->string()->description(__('toolkits.mcp.tools.archive.toolkit'))->required(),
            'version' => $schema->integer()->description(__('toolkits.mcp.tools.archive.version'))->required(),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function commandFor(Request $request): Command
    {
        $entry = $this->drafter->entryNamed($request->string('toolkit')->toString());

        return new ArchiveToolkitEntryCommand($entry->id, ToolkitVersionData::from($request));
    }
}
