<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use Domain\Plugins\Models\PluginRelease;
use Domain\Plugins\Support\PluginPackage;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One line of a list about a plugin that opens a page: its name, the words under it and the address.
 */
#[TypeScript]
final class PluginLineData extends JournalData
{
    public function __construct(
        public readonly string $name,
        public readonly string $line,
        public readonly string $href,
    ) {}

    /**
     * The line of a release that opens its review.
     */
    public static function fromPluginRelease(PluginRelease $release): self
    {
        return self::from([
            'name' => PluginPackage::nameIn($release->manifest),
            'line' => "{$release->version} · {$release->source_type->label()}",
            'href' => route('plugins.releases.show', [$release->plugin_id, $release->id]),
        ]);
    }
}
