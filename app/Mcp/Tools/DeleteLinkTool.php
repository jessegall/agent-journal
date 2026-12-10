<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Engine\Records\Commands\DeleteLink\DeleteLinkCommand;
use App\Mcp\CommandTool;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Unlinks two records.')]
final class DeleteLinkTool extends CommandTool
{
    protected string $name = 'links_delete';

    /**
     * The arguments of the tool.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'link' => $schema->string()->description('The id of the link.')->required(),
        ];
    }

    /**
     * Makes the command that deletes the link.
     */
    protected function commandFor(Request $request, Actor $actor): Command
    {
        return new DeleteLinkCommand($actor->getKey(), $request->string('link')->toString());
    }
}
