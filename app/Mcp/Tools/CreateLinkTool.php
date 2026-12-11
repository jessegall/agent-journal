<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Engine\Records\Commands\CreateLink\CreateLinkCommand;
use App\Mcp\CommandTool;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Links two records of any kind, each written as its type and id, such as note:01J... and doc:01J....')]
final class CreateLinkTool extends CommandTool
{
    protected string $name = 'links_create';

    /**
     * The arguments of the tool.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'source' => $schema->string()->description('One record, written type:id.')->required(),
            'target' => $schema->string()->description('The other record, written type:id.')->required(),
        ];
    }

    /**
     * Makes the command that creates the link between the two records.
     */
    protected function commandFor(Request $request, Actor $actor): Command
    {
        $source = $request->string('source')->toString();
        $target = $request->string('target')->toString();

        return new CreateLinkCommand($actor->getKey(), $source, $target);
    }
}
