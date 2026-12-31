<?php

declare(strict_types=1);

namespace Domain\Documents\Mcp\Tools;

use App\Mcp\Attributes\UseWords;
use Domain\Documents\Commands\HandInReport\HandInReportCommand;
use Domain\Documents\Enums\DocumentType;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Hands in the report of an agent on its work.
 */
#[Name('reports_hand_in')]
#[UseWords('documents.mcp.tools.hand_in_report.done')]
#[Description('documents.mcp.tools.hand_in_report.description')]
final class HandInReportTool extends DocumentWritingTool
{
    protected string $command = HandInReportCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()->description(__('documents.mcp.tools.hand_in_report.title.description'))->required(),
            'abstract' => $schema->string()
                ->description(__('documents.mcp.tools.hand_in_report.abstract.description'))
                ->required(),
            'body' => $schema->string()->description(__('documents.mcp.tools.hand_in_report.body.description'))->required(),
            'type' => $schema->string()
                ->enum(DocumentType::class)
                ->description(__('documents.mcp.tools.hand_in_report.type.description'))
                ->required(),
        ];
    }
}
