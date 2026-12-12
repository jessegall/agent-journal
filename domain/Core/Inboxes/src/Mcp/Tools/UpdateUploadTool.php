<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Core\Inboxes\Commands\UpdateUpload\UpdateUploadCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Moves a file given in one of your inboxes to the shared folder, where every agent finds it under /uploads/shared.')]
final class UpdateUploadTool extends CommandTool
{
    protected string $name = 'uploads_update';

    protected string $command = UpdateUploadCommand::class;

    /**
     * The input the tool takes.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'inbox' => $schema->string()->description('The id of the inbox the file was given in.')->required(),
            'upload' => $schema->string()->description('The id of the file.')->required(),
        ];
    }
}
