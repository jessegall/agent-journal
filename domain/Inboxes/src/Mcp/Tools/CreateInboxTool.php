<?php

declare(strict_types=1);

namespace Domain\Inboxes\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Inboxes\Commands\CreateInbox\CreateInboxCommand;
use Domain\Inboxes\Data\CreateInboxData;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Creates an inbox, with its first members.')]
final class CreateInboxTool extends CommandTool
{
    protected string $name = 'inboxes_create';

    /**
     * The input the tool takes.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'label' => $schema->string()->description('The inbox\'s label.')->required(),
            'members' => $schema->array()->items($schema->string())->description('The ids of the actors in the inbox from the start.'),
        ];
    }

    /**
     * The command the request asks for: creates the inbox.
     */
    protected function commandFor(Request $request, Actor $actor): Command
    {
        $data = CreateInboxData::validateAndCreate(['label' => $request->string('label')->toString()]);

        $memberIds = $request->array('members');

        return new CreateInboxCommand($actor->getKey(), $data, $memberIds);
    }
}
