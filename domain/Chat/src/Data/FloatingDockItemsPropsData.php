<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Http\Attributes\DataResolver;
use Domain\Chat\Events\DockItemEvent;
use Domain\Chat\Http\Resolvers\FloatingDockItemsResolver;
use Inertia\OptionalProp;
use Inertia\ProvidesInertiaProperties;
use Inertia\RenderContext;
use Override;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The docked cards a tab floats as windows, shared with every page but read only when a page asks for them.
 */
#[TypeScript]
final class FloatingDockItemsPropsData extends JournalData implements ProvidesInertiaProperties
{
    /**
     * @var list<DockItemData>
     */
    #[DataCollectionOf(DockItemData::class)]
    #[DataResolver(FloatingDockItemsResolver::class, invalidatedBy: [DockItemEvent::class])]
    public OptionalProp|array $floatingDockItems;

    /**
     * The props as the page shares them, each property a top-level prop of its own.
     *
     * @return array<string, mixed>
     */
    #[Override]
    public function toInertiaProperties(RenderContext $context): array
    {
        return $this->toArray();
    }
}
