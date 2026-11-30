<?php

declare(strict_types=1);

namespace App\Http\View\Settings;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One group of settings: whose it is and the revision the page read, its words, its switch when it has one, and its
 * settings. Connected projects is switched by its remote projects setting and shows the connected projects; the tunnel
 * shows where it stands.
 */
#[TypeScript]
final class SettingsGroupView extends Data
{
    /**
     * @param  list<SettingRowView>  $rows
     */
    public function __construct(
        public readonly string $owner,
        public readonly int $revision,
        public readonly string $key,
        public readonly string $label,
        public readonly string|null $description,
        public readonly bool $isSwitched,
        public readonly bool $isOn,
        public readonly bool $isConnections,
        public readonly bool $isTunnel,
        public readonly string|null $switchKey,
        #[DataCollectionOf(SettingRowView::class)]
        public readonly array $rows,
    ) {}
}
