<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Mcp\Attributes\UseWords;
use App\Mcp\CommandTool;
use Domain\Core\Inboxes\Commands\UpdateUpload\UpdateUploadCommand;
use Domain\Core\Inboxes\Models\Inbox;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('uploads_update')]
#[UseWords('inboxes.mcp.tools.update_upload.done')]
#[Description('inboxes.mcp.tools.update_upload.description')]
#[Policy(Inbox::class, Authorize::Use)]
final class UpdateUploadTool extends CommandTool
{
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
