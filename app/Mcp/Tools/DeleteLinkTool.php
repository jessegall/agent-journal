<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Engine\Records\Commands\DeleteLink\DeleteLinkCommand;
use App\Mcp\CommandTool;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('Unlinks two records.')]
final class DeleteLinkTool extends CommandTool
{
    protected string $name = 'links_delete';

    protected string $command = DeleteLinkCommand::class;

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'link' => $schema->string()->description('The id of the link.')->required(),
        ];
    }
}
