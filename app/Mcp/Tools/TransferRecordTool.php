<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Engine\Bus\Command;
use App\Engine\Records\Commands\TransferRecord\TransferRecordCommand;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Mcp\Attributes\UseWords;
use App\Mcp\CommandTool;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('records_hand_over')]
#[UseWords('core.mcp.tools.transfer_record.done')]
#[Description('core.mcp.tools.transfer_record.description')]
final class TransferRecordTool extends CommandTool
{
    protected string $command = TransferRecordCommand::class;

    public function __construct(private readonly RecordTypeRegistry $types) {}

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        $record = __('core.mcp.tools.transfer_record.record.description');

        return [
            'record' => $schema->string()->description($record)->required(),
            'to' => $schema->string()->description(__('core.mcp.tools.transfer_record.to.description'))->required(),
        ];
    }

    /**
     * The command on the record, found by its number when it is called by one.
     */
    #[Override]
    protected function commandFor(Request $request): Command
    {
        $record = $this->types->referenceOf($request->string('record')->toString());

        return new TransferRecordCommand($record->toText(), $request->string('to')->toString());
    }
}
