<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Core\Inboxes\Commands\UpdateUpload\UpdateUploadCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Moves a file given in one of your inboxes to the shared folder, where every agent finds it under /uploads/shared.')]
final class UpdateUploadTool extends CommandTool
{
    protected string $name = 'uploads_update';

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

    /**
     * The command to run: shares the file.
     */
    protected function commandFor(Request $request, Actor $actor): Command
    {
        $inboxId = $request->string('inbox')->toString();
        $uploadId = $request->string('upload')->toString();

        return new UpdateUploadCommand($actor->getKey(), $inboxId, $uploadId);
    }
}
