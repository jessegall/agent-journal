<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\UpdateTunnelAccess;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\InternalCommand;
use Domain\JournalLinks\Commands\JournalTunnelCommand;
use Domain\JournalLinks\Data\UpdateTunnelAccessData;
use Domain\JournalLinks\Enums\TunnelProvider;
use Domain\JournalLinks\Resources\JournalTunnelResource;

/**
 * Changes what the tunnel of a service is opened with: its server, or its key, which is kept sealed.
 *
 * @extends JournalTunnelCommand<JournalTunnelResource>
 */
#[Atomic]
#[InternalCommand]
final readonly class UpdateTunnelAccessCommand extends JournalTunnelCommand
{
    public function __construct(public TunnelProvider $provider, public UpdateTunnelAccessData $data) {}
}
