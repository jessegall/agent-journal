<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Data;

use App\Engine\Data\JournalData;
use App\Http\Attributes\DataResolver;
use Domain\Integrations\Events\ServiceIconEvent;
use Domain\Integrations\Http\Resolvers\ProviderIconsResolver;
use Inertia\LiveProp;
use Inertia\ProvidesInertiaProperties;
use Inertia\RenderContext;
use Override;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The kept icons of providers, which every signed-in page draws in the place of our own brand icons.
 */
#[TypeScript]
final class ProviderIconPropsData extends JournalData implements ProvidesInertiaProperties
{
    /**
     * @var LiveProp|array<string, string>
     */
    #[DataResolver(ProviderIconsResolver::class, reloadSignals: [ServiceIconEvent::class])]
    public LiveProp|array $providerIcons;

    /**
     * The props as the page shares them, each property a top-level prop of its own.
     *
     * @param  RenderContext  $context
     * @return array<string, mixed>
     */
    #[Override]
    public function toInertiaProperties(RenderContext $context): array
    {
        return $this->toArray();
    }
}
