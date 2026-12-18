<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Core\Inboxes\Commands\UpdateUpload\UpdateUploadCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('inboxes.mcp.tools.update_upload.description')]
final class UpdateUploadTool extends CommandTool
{
    protected string $name = 'uploads_update';

    protected string $command = UpdateUploadCommand::class;

    /**
     * The input the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'inbox' => $schema->string()
                ->description(__('inboxes.mcp.tools.update_upload.inbox.description'))
                ->required(),
            'upload' => $schema->string()
                ->description(__('inboxes.mcp.tools.update_upload.upload.description'))
                ->required(),
        ];
    }
}
