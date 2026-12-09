<?php

declare(strict_types=1);

namespace App\Http\Requests\Services\Data;

use App\Http\Requests\Services\Enums\ServiceGroup;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One tab of the Services page: the engine's services as the updater last observed them, and when, or the agent
 * daemon's containers; unavailable when no updater observes the installation or the daemon cannot be reached.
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
        public readonly MachineUsage|null $machine = null,
    ) {}

    /**
     * @param  list<ServiceListItemData>  $items
     */
    public static function page(
        ServiceGroup $group,
        bool $isAvailable,
        string|null $observedAt,
        array $items,
        MachineUsage|null $machine = null,
    ): self {
        return self::from([
            'group' => $group,
            'isAvailable' => $isAvailable,
            'observedAt' => $observedAt,
            'items' => $items,
            'machine' => $machine,
        ]);
    }
}
