<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\ResumeTurnDelivery;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use Domain\Core\Agents\Data\DeliveryVersionData;
use Domain\Core\Agents\Models\TurnDelivery;
use Domain\Core\Agents\Resources\TurnDeliveryResource;

/**
 * Tries again the turn that hands waiting messages to an agent whose start failed.
 *
 * @extends Command<TurnDeliveryResource>
 */
#[PageCommand]
#[Policy(TurnDelivery::class, Authorize::Update)]
final readonly class ResumeTurnDeliveryCommand extends Command
{
    public function __construct(
        #[Target(TurnDelivery::class)]
        public string $deliveryId,
        public DeliveryVersionData $data,
    ) {}
}
