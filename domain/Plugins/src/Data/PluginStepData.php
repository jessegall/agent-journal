<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use Domain\Plugins\Models\PluginRelease;
use Domain\Plugins\Support\ReleaseStanding;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What a plugin waits for: the word on its button and the page that does it.
 */
#[TypeScript]
final class PluginStepData extends JournalData
{
    public function __construct(public readonly string $label, public readonly string $href) {}

    /**
     * What the owner does about the release that waits: its review, or the page of a plugin that projects use, where each
     * of them is updated.
     */
    public static function to(PluginRelease $waiting, ReleaseStanding $standing): self
    {
        $label = $standing->current()->isUsable() ? __('plugins.list.update') : __('plugins.list.review');

        $href = self::addressFor($waiting, $standing);

        return self::from([
            'label' => $label,
            'href' => $href,
        ]);
    }

    /**
     * The page of a plugin that projects use, or the review of the release.
     */
    private static function addressFor(PluginRelease $waiting, ReleaseStanding $standing): string
    {
        if ($standing->isInUse()) {
            return route('plugins.show', $waiting->plugin_id);
        }

        return route('plugins.releases.show', [$waiting->plugin_id, $waiting->id]);
    }
}
