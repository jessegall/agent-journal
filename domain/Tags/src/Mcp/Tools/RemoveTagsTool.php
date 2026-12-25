<?php

declare(strict_types=1);

namespace Domain\Tags\Mcp\Tools;

use App\Mcp\Attributes\UseWords;
use App\Mcp\CommandTool;
use Domain\Tags\Commands\UntagRecords\UntagRecordsCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Takes tags off records.
 */
#[Name('tags_remove')]
#[UseWords('tags.mcp.tools.remove.done')]
#[Description('tags.mcp.tools.remove.description')]
final class RemoveTagsTool extends CommandTool
{
    protected string $command = UntagRecordsCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'names' => $schema->array()
                ->items($schema->string())
                ->description(__('tags.mcp.tools.remove.names.description'))
                ->required(),
            'records' => $schema->array()
                ->items($schema->string())
                ->description(__('tags.mcp.tools.remove.records.description'))
                ->required(),
        ];
    }
}
