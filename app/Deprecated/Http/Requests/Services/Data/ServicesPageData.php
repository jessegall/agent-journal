<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Services\Data;

use App\Deprecated\Http\Requests\Services\Enums\ServiceGroup;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use App\Deprecated\Http\Requests\Services\Data\ServiceListItemData;

/**
 * One tab of the Services page: the engine's services as the updater last observed them, and when, or the agent
 * daemon's containers; unavailable when no updater observes the installation or the daemon cannot be reached.
 *
 * @deprecated
 */
#[TypeScript]
final class ServicesPageData extends Data
{
    /**
     * @param  list<ServiceListItemData>  $items
     */
    public function __construct(
        public readonly ServiceGroup $group,
        public readonly bool $isAvailable,
        public readonly string|null $observedAt,
        #[DataCollectionOf(ServiceListItemData::class)]
        public readonly array $items,
    ) {}

    /**
     * @param  list<ServiceListItemData>  $items
     */
    public static function page(
        ServiceGroup $group,
        bool $isAvailable,
        string|null $observedAt,
        array $items,
    ): self {
        return self::from([
            'group' => $group,
            'isAvailable' => $isAvailable,
            'observedAt' => $observedAt,
            'items' => $items,
        ]);
    }
}
