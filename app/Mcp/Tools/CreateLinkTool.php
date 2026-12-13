<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Engine\Bus\Command;
use App\Engine\Records\Commands\CreateLink\CreateLinkCommand;
use App\Engine\Records\RecordTypeRegistry;
use App\Mcp\CommandTool;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('Links two records of any kind, each written as its type and id, such as note:01J... and doc:01J....')]
final class CreateLinkTool extends CommandTool
{
    protected string $name = 'links_create';

    protected string $command = CreateLinkCommand::class;

    public function __construct(private readonly RecordTypeRegistry $types) {}

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'source' => $schema->string()->description('One record, written type:number or type:id, such as rule:12.')->required(),
            'target' => $schema->string()->description('The other record, written type:number or type:id, such as rule:12.')->required(),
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
