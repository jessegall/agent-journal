<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Engine\Records\Commands\DeleteLink\DeleteLinkCommand;
use App\Mcp\CommandTool;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('links_delete')]
#[Description('core.mcp.tools.delete_link.description')]
final class DeleteLinkTool extends CommandTool
{
    protected string $command = DeleteLinkCommand::class;

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'link' => $schema->string()->description(__('core.mcp.tools.delete_link.link.description'))->required(),
        ];
    }
}
