<?php

declare(strict_types=1);

namespace App\Sharing\Commands\RecordGatewayOutcome;

use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Attributes\HandledBy;
use App\Bus\Enums\CommandEntry;
use App\Sharing\Enums\GatewayOutcome;
use App\Sharing\SharingCommand;
use App\Sharing\Support\Gateways\GatewayOperation;

/**
 * The sharing supervisor's run reports what became of an operation it claimed, under the same endpoint version and
 * lease token; a stale run, another version or an expired lease is refused.
 *
 * @extends SharingCommand<null>
 */
#[HandledBy(RecordGatewayOutcomeHandler::class)]
#[CommandEntryAttribute(CommandEntry::ShareGateway, 'sharing supervisor')]
final readonly class RecordGatewayOutcomeCommand extends SharingCommand
{
    public function __construct(
        public string $runId,
        public string $operationId,
        public GatewayOutcome $outcome,
        public int $endpointVersion,
        public string $leaseToken,
    ) {}

    /**
     * What became of the claimed operation, reported under the run, endpoint version and lease it was claimed with.
     */
    public static function of(GatewayOperation $operation, GatewayOutcome $outcome): self
    {
        return new self(
            $operation->runId,
            $operation->operationId,
            endpointVersion: $operation->endpointVersion,
            leaseToken: $operation->leaseToken,
            outcome: $outcome,
        );
    }
}
