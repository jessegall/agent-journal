<?php

declare(strict_types=1);

namespace App\Sharing\Commands\MakeShareGatewayDefault;

use App\Bus\Attributes\AtomicChildren;
use App\Sharing\Commands\SetDefaultShareGateway\SetDefaultShareGatewayCommand;
use App\Sharing\Commands\Support\SharingCommandHandler;
use App\Sharing\Enums\ShareAuditType;
use App\Sharing\Models\ShareAudit;
use Generator;

/**
 * Moves the default to the revision and audits the change, in one transaction.
 */
#[AtomicChildren('Selecting the default and its audit commit together.')]
final readonly class MakeShareGatewayDefaultHandler extends SharingCommandHandler
{
    /**
     * @return Generator<int, SetDefaultShareGatewayCommand, null, null>
     */
    public function handle(MakeShareGatewayDefaultCommand $command): Generator
    {
        yield new SetDefaultShareGatewayCommand($command->configurationId);
        ShareAudit::create(null, ShareAuditType::GatewayChanged, $command->dispatchedBy(), 'default');

        return null;
    }
}
