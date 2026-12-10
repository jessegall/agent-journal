<?php

declare(strict_types=1);

namespace Domain\Documents\Mcp\Tools;

use App\Bus\Attributes\DispatchesCommand;
use App\Mcp\Support\ToolArgumentSet;
use Domain\Documents\Commands\EditDocument\EditDocumentCommand;
use Domain\Documents\Dtos\SectionEdit;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

/**
 * @deprecated
 */
#[IsIdempotent]
#[IsDestructive(true)]
#[Name('documents_edit')]
#[DispatchesCommand(EditDocumentCommand::class)]
#[Description('Replace one section of an open edit using text or one sealed upload.')]
final class EditDocumentTool extends DraftWriteTool
{
    protected function writeSchema(JsonSchema $schema): array
    {
        return [
            'doc_id' => $this->referenceSchema($schema),
            'edit_id' => $schema->string()->max(64)->required(),
            'expected_revision' => $schema->integer()->min(1)->required(),
            'section' => $schema->string()->max(240)->required(),
            'body' => $schema->string(),
            'upload_id' => $this->optionalRecordIdArgument($schema),
        ];
    }

    protected function command(ToolArgumentSet $arguments): EditDocumentCommand
    {
        $draft = $this->target($arguments, $arguments->positiveInteger('expected_revision'));
        $section = $arguments->text('section');
        $body = $arguments->optionalString('body');
        $uploadId = $arguments->optionalUlid('upload_id');

        return new EditDocumentCommand($draft, new SectionEdit($section, $body, $uploadId));
    }
}
