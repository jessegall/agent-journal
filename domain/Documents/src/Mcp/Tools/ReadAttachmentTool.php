<?php

declare(strict_types=1);

namespace Domain\Documents\Mcp\Tools;

use App\Mcp\Data\ToolResult;
use App\Mcp\Support\ToolArgumentSet;
use Domain\Documents\Contracts\Attachments\AttachmentPager;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

/**
 * @deprecated
 */
#[IsReadOnly]
#[Name('attachments_read')]
#[Description('Read private sealed upload text by id.')]
final class ReadAttachmentTool extends PublicationReadTool
{
    public function __construct(private readonly AttachmentPager $attachments) {}

    public function schema(JsonSchema $schema): array
    {
        return [
            'attachment_id' => $this->recordIdArgument($schema),
            'continuation' => $schema->string(),
        ];
    }

    protected function read(ToolArgumentSet $arguments): ToolResult
    {
        return $this->attachments->attachment($arguments->ulid('attachment_id'), $arguments->continuation());
    }
}
