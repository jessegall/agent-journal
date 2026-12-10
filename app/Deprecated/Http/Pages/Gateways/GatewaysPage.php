<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Gateways;

use App\Deprecated\Http\Attributes\DataResolver;
use App\Deprecated\Http\Pages\Gateways\Resolvers\GatewayConfigureDataResolver;
use App\Deprecated\Http\Pages\Gateways\Resolvers\GatewayRevisionsDataResolver;
use App\Deprecated\Http\Pages\Gateways\Resolvers\SharingRunningDataResolver;
use App\Deprecated\Http\Pages\PageObject;
use App\Deprecated\Sharing\Data\GatewayConfigureSectionData;
use App\Deprecated\Sharing\Data\GatewayRevisionData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The owner's share gateways: whether sharing runs, every revision with its readiness, endpoint and the shares disabling
 * it would revoke, and what configuring a gateway offers.
 *
 * @deprecated
 */
#[TypeScript]
final class GatewaysPage extends PageObject
{
    public const string COMPONENT = 'sharing/Gateways';

    /**
     * @param  list<GatewayRevisionData>  $revisions
     */
    public function __construct(
        #[DataResolver(SharingRunningDataResolver::class)]
        public readonly bool $isSharingRunning,
        #[DataCollectionOf(GatewayRevisionData::class), DataResolver(GatewayRevisionsDataResolver::class)]
        public readonly ClosureLazy|array $revisions,
        #[DataResolver(GatewayConfigureDataResolver::class)]
        public readonly ClosureLazy|GatewayConfigureSectionData $configure,
    ) {}

    public function title(): string
    {
        return 'Share gateways';
    }

    public function component(): string
    {
        return self::COMPONENT;
    }

    protected function tabTitle(): string
    {
        return $this->title();
    }
}
