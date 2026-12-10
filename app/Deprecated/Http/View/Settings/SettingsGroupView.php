<?php

declare(strict_types=1);

namespace App\Deprecated\Http\View\Settings;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use App\Deprecated\Http\View\Settings\SettingItemView;

/**
 * One group of settings: whose it is and the revision the page read, its words, its switch when it has one, and its
 * settings.
 *
 * @deprecated
 */
#[TypeScript]
final class SettingsGroupView extends Data
{
    /**
     * @param  list<SettingItemView>  $items
     */
    public function __construct(
        public readonly string $owner,
        public readonly int $revision,
        public readonly string $key,
        public readonly string $label,
        public readonly string|null $description,
        public readonly bool $isSwitched,
        public readonly bool $isOn,
        #[DataCollectionOf(SettingItemView::class)]
        public readonly array $items,
    ) {}
}
