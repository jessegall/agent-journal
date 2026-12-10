<?php

declare(strict_types=1);

namespace Domain\Inboxes\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Inboxes\Commands\UpdateInbox\UpdateInboxCommand;
use Domain\Inboxes\Data\UpdateInboxData;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Changes an inbox\'s label.')]
final class UpdateInboxTool extends CommandTool
{
    protected string $name = 'inboxes_update';

    /**
     * The input the tool takes.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'inbox' => $schema->string()->description('The id of the inbox.')->required(),
            'label' => $schema->string()->description('The inbox\'s label.')->required(),
        ];
    }

    /**
     * The command the request asks for: updates the inbox.
     */
    protected function commandFor(Request $request, Actor $actor): Command
    {
        $data = UpdateInboxData::validateAndCreate(['label' => $request->string('label')->toString()]);

        return new UpdateInboxCommand($actor->getKey(), $request->string('inbox')->toString(), $data);
    }
}
