<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Engine\Records\Commands\CreateLink\CreateLinkCommand;
use App\Mcp\CommandTool;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('Links two records of any kind, each written as its type and id, such as note:01J... and doc:01J....')]
final class CreateLinkTool extends CommandTool
{
    protected string $name = 'links_create';

    protected string $command = CreateLinkCommand::class;

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'source' => $schema->string()->description('One record, written type:id.')->required(),
            'target' => $schema->string()->description('The other record, written type:id.')->required(),
        ];
    }
}
