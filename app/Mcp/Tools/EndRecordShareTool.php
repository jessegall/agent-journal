<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Command;
use App\Engine\Records\AudienceReader;
use App\Engine\Records\Commands\EndRecordShare\EndRecordShareCommand;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Mcp\Attributes\UseWords;
use App\Mcp\CommandTool;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('records_unshare')]
#[UseWords('core.mcp.tools.end_record_share.done')]
#[Description('core.mcp.tools.end_record_share.description')]
final class EndRecordShareTool extends CommandTool
{
    protected string $command = EndRecordShareCommand::class;

    public function __construct(
        private readonly RecordTypeRegistry $types,
        private readonly AudienceReader $audiences,
        private readonly CurrentActor $current,
    ) {}

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'record' => $schema->string()->description(__('core.mcp.tools.end_record_share.record.description'))->required(),
            'with' => $schema->string()->description(__('core.mcp.tools.end_record_share.with.description'))->required(),
        ];
    }

    /**
     * The command on the record, found by its number when it is called by one.
     */
    #[Override]
    protected function commandFor(Request $request): Command
    {
        $record = $this->types->referenceOf($request->string('record')->toString());
        $audience = $this->audiences->named($request->string('with')->toString(), $this->current->actor()->actorId());

        return new EndRecordShareCommand($record->toText(), $audience);
    }
}
