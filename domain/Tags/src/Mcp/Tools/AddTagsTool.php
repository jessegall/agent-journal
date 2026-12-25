<?php

declare(strict_types=1);

namespace Domain\Tags\Mcp\Tools;

use App\Mcp\Attributes\UseWords;
use App\Mcp\CommandTool;
use Domain\Tags\Commands\TagRecords\TagRecordsCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Puts tags on records.
 */
#[Name('tags_add')]
#[UseWords('tags.mcp.tools.add.done')]
#[Description('tags.mcp.tools.add.description')]
final class AddTagsTool extends CommandTool
{
    protected string $command = TagRecordsCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'names' => $schema->array()
                ->items($schema->string())
                ->description(__('tags.mcp.tools.add.names.description'))
                ->required(),
            'records' => $schema->array()
                ->items($schema->string())
                ->description(__('tags.mcp.tools.add.records.description'))
                ->required(),
            'isNew' => $schema->boolean()->description(__('tags.mcp.tools.add.is_new.description')),
        ];
    }
}
