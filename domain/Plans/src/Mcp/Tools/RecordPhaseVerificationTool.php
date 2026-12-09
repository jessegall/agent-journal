<?php

declare(strict_types=1);

namespace Domain\Plans\Mcp\Tools;

use App\Bus\Attributes\DispatchesCommand;
use App\Mcp\Data\ToolResult;
use App\Mcp\Support\ToolArgumentSet;
use App\Support\Data\RecordIdentity;
use Domain\Plans\Commands\RecordPhaseVerification\RecordPhaseVerificationCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use PhpOption\Option;

#[IsIdempotent]
#[IsDestructive(false)]
#[Name('phases_record_verification')]
#[DispatchesCommand(RecordPhaseVerificationCommand::class)]
#[Description(
    "Record that a test or check you ran at a phase's end proves the phase: the phase and the result receipt its run "
    .'answered.',
)]
final class RecordPhaseVerificationTool extends PlanWriteTool
{
    protected function writeSchema(JsonSchema $schema): array
    {
        return [
            'phase_id' => $this->recordIdArgument($schema),
            'receipt_id' => $this->recordIdArgument($schema),
        ];
    }

    protected function command(ToolArgumentSet $arguments): RecordPhaseVerificationCommand
    {
        return new RecordPhaseVerificationCommand($arguments->ulid('phase_id'), $arguments->ulid('receipt_id'));
    }

    /**
     * @param  Option<RecordIdentity>  $replied
     */
    protected function present(Option $replied): ToolResult
    {
        $verification = $replied->get();

        return ToolResult::succeeded(['verification_id' => $verification->id]);
    }
}
