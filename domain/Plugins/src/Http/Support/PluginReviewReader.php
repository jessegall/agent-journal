<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Support;

use App\Engine\Options\Option;
use Domain\Plugins\Data\PluginApprovalData;
use Domain\Plugins\Data\PluginFactData;
use Domain\Plugins\Data\PluginReleasePreviewData;
use Domain\Plugins\Data\PluginReviewData;
use Domain\Plugins\Data\StateLabelData;
use Domain\Plugins\Models\PluginRelease;

/**
 * Reads what an owner reviews of one release before approving it.
 */
final readonly class PluginReviewReader
{
    /**
     * The review of the release.
     */
    public function read(PluginRelease $release): PluginReviewData
    {
        $preview = PluginReleasePreviewData::fromPluginReleaseResource($release->asResource());
        $source = $preview->source;

        $approval = Option::when(
            $release->isStaged(),
            static fn (): PluginApprovalData => PluginApprovalData::from([
                'href' => route('plugins.releases.approve', [$release->plugin_id, $release->id]),
                'digest' => $release->digest,
            ]),
        );

        return PluginReviewData::from([
            'name' => $preview->name,
            'version' => $preview->version,
            'source' => $source->type->label(),
            'place' => SourcePlace::of($source->location),
            'origin' => ReleaseContentsBuilder::originOf($release),
            'state' => StateLabelData::fromPluginReleaseStatus($preview->status),
            'contents' => ReleaseContentsBuilder::contentsOf($release),
            'settings' => self::settingsOf($preview->settings),
            'approval' => $approval,
        ]);
    }

    /**
     * Each setting with its default in words.
     *
     * @param  array<string, mixed>  $defaults
     * @return list<PluginFactData>
     */
    private static function settingsOf(array $defaults): array
    {
        $facts = [];

        foreach ($defaults as $key => $default) {
            $facts[] = PluginFactData::from([
                'label' => (string) $key,
                'lines' => ReleaseContentsBuilder::valueLines($default),
            ]);
        }

        return $facts;
    }
}
