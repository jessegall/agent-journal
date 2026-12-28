<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Http\Attributes\DataResolver;
use Domain\Chat\Http\Resolvers\FloatingDockItemsResolver;
use Inertia\OptionalProp;
use Inertia\ProvidesInertiaProperties;
use Inertia\RenderContext;
use Override;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The docked cards a tab floats as windows, shared with every page but read only when a page requests them.
 */
#[TypeScript]
final class FloatingDockItemsPropsData extends JournalData implements ProvidesInertiaProperties
{
    /**
     * The name of the prop with the cards, by the id of their docked item.
     */
    public const string ITEMS = 'floatingDockItems';

    /**
     * What each window shows; null for a card that is closed or gone.
     *
     * @var OptionalProp|array<string, DockItemData|null>
     */
    #[DataResolver(FloatingDockItemsResolver::class)]
    #[LiteralTypeScriptType('Record<string, DockItemData | null>')]
    public OptionalProp|array $floatingDockItems;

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
