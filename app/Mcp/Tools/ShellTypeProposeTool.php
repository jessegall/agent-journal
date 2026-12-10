<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Bus\Attributes\DispatchesCommand;
use App\Mcp\Data\ProposalReceived;
use App\Mcp\Data\ToolResult;
use App\Mcp\Support\ToolArgumentSet;
use App\Shell\Commands\ProposeRuleDeclaration\ProposeRuleDeclarationCommand;
use App\Shell\Data\ProposalReceipt;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use PhpOption\Option;

/**
 * Proposes the command type a held command request waits on: its declaration of evidence, examples and rule.
 *
 * @deprecated
 */
#[Name(self::NAME)]
#[IsDestructive(false)]
#[DispatchesCommand(ProposeRuleDeclarationCommand::class)]
#[Description(
    'Propose the command type a held command request waits on, for the owner to approve: a declaration file as JSON text, {"declarations": [one declaration with its request_id, evidence, examples and rule]}.',
)]
final class ShellTypeProposeTool extends JournalWriteTool
{
    public const string NAME = 'shell_types_propose';

    protected function writeSchema(JsonSchema $schema): array
    {
        return [
            'request' => $this->recordIdArgument($schema),
            'declaration_file' => $schema->string()->required(),
        ];
    }

    protected function command(ToolArgumentSet $arguments): ProposeRuleDeclarationCommand
    {
        $shellRequestId = $arguments->ulid('request');
        $declarationFile = $arguments->text('declaration_file');

        return new ProposeRuleDeclarationCommand(
            $shellRequestId,
            $declarationFile,
        );
    }

    /**
     * @param  Option<ProposalReceipt>  $replied
     */
    protected function present(Option $replied): ToolResult
    {
        $reply = $replied->get();

        return ToolResult::succeeded(ProposalReceived::from($reply->toArray()));
    }
}
