<?php

declare(strict_types=1);

namespace App\Http\View\Sharing;

use App\Models\Sharing\ShareGatewayConfiguration;
use App\Models\Sharing\ShareInstallation;
use App\Sharing\Data\GatewayConfigurePartData;
use App\Sharing\Data\GatewayRevisionData;
use App\Sharing\Support\ShareGatewayRegistry;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Lazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The owner's share gateways: whether sharing runs, every revision with its readiness, endpoint and the shares disabling
 * it would revoke, and what configuring a gateway offers.
 */
#[TypeScript]
final class GatewaysPage extends Data
{
    public readonly Lazy|bool $isSharingRunning;

    /**
     * @var list<GatewayRevisionData>
     */
    #[DataCollectionOf(GatewayRevisionData::class)]
    public readonly Lazy|array $revisions;

    public readonly Lazy|GatewayConfigurePartData $configure;

    public function __construct(
        // ----------[ Dependencies ]----------

        #[Hidden, FromContainer(ShareGatewayRegistry::class)]
        public readonly ShareGatewayRegistry $gateways,
    ) {
        $this->isSharingRunning = Lazy::closure(fn () => ShareInstallation::hasLiveRun());
        $this->revisions = Lazy::closure(fn () => $this->resolveRevisions());
        $this->configure = Lazy::closure(fn () => GatewayConfigurePartData::from(['gatewayKeys' => $this->gateways->keys()]));
    }

    // ----------[ Resolvers ]----------

    /**
     * @return list<GatewayRevisionData>
     */
    private function resolveRevisions(): array
    {
        return array_map(
            fn (ShareGatewayConfiguration $configuration) => GatewayRevisionData::fromConfiguration(
                $configuration,
                $this->gateways,
            ),
            ShareGatewayConfiguration::findAllRevisions(),
        );
    }
}
