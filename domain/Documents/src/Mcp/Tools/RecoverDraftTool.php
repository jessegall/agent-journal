<?php

declare(strict_types=1);

namespace Domain\Documents\Mcp\Tools;

use App\Bus\Attributes\DispatchesCommand;
use App\Mcp\Support\ToolArgumentSet;
use Domain\Documents\Commands\RecoverDraft\RecoverDraftCommand;
use Domain\Documents\Dtos\RetainedDraftAddress;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

/**
 * @deprecated
 */
#[IsIdempotent]
#[IsDestructive(false)]
#[Name('drafts_recover')]
#[DispatchesCommand(RecoverDraftCommand::class)]
#[Description('Open an authorized saved draft as a new private edit.')]
final class RecoverDraftTool extends DraftWriteTool
{
    protected function writeSchema(JsonSchema $schema): array
    {
        return [
            'document_id' => $this->recordIdArgument($schema),
            'draft_id' => $this->recordIdArgument($schema),
            'expected_revision' => $schema->integer()->min(1)->required(),
        ];
    }

    protected function command(ToolArgumentSet $arguments): RecoverDraftCommand
    {
        $draft = new RetainedDraftAddress($arguments->ulid('document_id'), $arguments->ulid('draft_id'));

        return new RecoverDraftCommand($draft, $arguments->positiveInteger('expected_revision'));
    }
}
