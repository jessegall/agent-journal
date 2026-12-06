<?php

declare(strict_types=1);

namespace App\Sharing\Commands\MakeShareGatewayDefault;

use App\Bus\Attributes\Atomic;
use App\Sharing\Commands\RecordShareAudit\RecordShareAuditCommand;
use App\Sharing\Commands\SetDefaultShareGateway\SetDefaultShareGatewayCommand;
use App\Sharing\Commands\Support\SharingCommandHandler;
use App\Sharing\Enums\ShareAuditType;
use Generator;

/**
 * Moves the default to the revision and audits the change, in one transaction.
 */
#[Atomic]
final readonly class MakeShareGatewayDefaultHandler extends SharingCommandHandler
{
    /**
     * @return Generator<int, SetDefaultShareGatewayCommand|RecordShareAuditCommand, null, null>
     */
    public function handle(MakeShareGatewayDefaultCommand $command): Generator
    {
        yield new SetDefaultShareGatewayCommand($command->configurationId);
        yield new RecordShareAuditCommand(ShareAuditType::GatewayChanged, 'default');

        return null;
    }
}
