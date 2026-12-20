<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Engine\Bus\Command;
use App\Engine\Records\Commands\CreateLink\CreateLinkCommand;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Mcp\CommandTool;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('links_create')]
#[Description('core.mcp.tools.create_link.description')]
final class CreateLinkTool extends CommandTool
{
    protected string $command = CreateLinkCommand::class;

    public function __construct(private readonly RecordTypeRegistry $types) {}

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'source' => $schema->string()->description(__('core.mcp.tools.create_link.source.description'))->required(),
            'target' => $schema->string()->description(__('core.mcp.tools.create_link.target.description'))->required(),
        ];
    }

    /**
     * The command that links both records, each found by its number when it is called by one.
     */
    #[Override]
    protected function commandFor(Request $request): Command
    {
        $source = $this->types->referenceOf($request->string('source')->toString());
        $target = $this->types->referenceOf($request->string('target')->toString());

        return new CreateLinkCommand($source->toText(), $target->toText());
    }
}
