<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use Domain\Plugins\Dto\PluginManifest;
use Domain\Plugins\Dto\PluginSettingField;
use Domain\Plugins\Enums\PluginReleaseStatus;
use Domain\Plugins\Resources\PluginReleaseResource;
use Domain\Plugins\Support\PluginPackage;

/**
 * What an owner reviews of a staged release before approving it, the same for every source: where it came from, the
 * digest to confirm, its files, of which those under skills/ are its skills, its permissions, its checks, its settings and
 * where it stands.
 */
final class PluginReleasePreviewData extends JournalData
{
    /**
     * @param  string  $plugin
     * @param  string  $release
     * @param  string  $key
     * @param  string  $name
     * @param  string  $version
     * @param  ReleaseSourceData  $source
     * @param  string  $digest  the digest to confirm when approving
     * @param  list<string>  $files
     * @param  list<string>  $permissions
     * @param  array<string, list<string>>  $checks  the file patterns of each check, by its id
     * @param  array<string, mixed>  $settings  the default of each setting, by its key
     * @param  PluginReleaseStatus  $status
     */
    public function __construct(
        public readonly string $plugin,
        public readonly string $release,
        public readonly string $key,
        public readonly string $name,
        public readonly string $version,
        public readonly ReleaseSourceData $source,
        public readonly string $digest,
        public readonly array $files,
        public readonly array $permissions,
        public readonly array $checks,
        public readonly array $settings,
        public readonly PluginReleaseStatus $status,
    ) {}

    /**
     * The preview of a release.
     */
    public static function fromPluginReleaseResource(PluginReleaseResource $release): self
    {
        $manifest = PluginManifest::of($release->manifest);

        $source = ReleaseSourceData::from([
            'type' => $release->sourceType,
            'location' => $release->sourceLocation,
            'revision' => $release->sourceRevision,
            'commit' => $release->commit,
        ]);

        $permissions = array_values(array_map(strval(...), $release->capabilities));
        $defaults = array_map(static fn (PluginSettingField $field): mixed => $field->default, $manifest->settings);

        return new self(
            $release->pluginId,
            $release->id,
            (string) $release->manifest['key'],
            PluginPackage::nameIn($release->manifest),
            $release->version,
            $source,
            $release->digest,
            $manifest->files,
            $permissions,
            $manifest->checks,
            $defaults,
            self::statusOf($release),
        );
    }

    /**
     * Where the release stands.
     */
    private static function statusOf(PluginReleaseResource $release): PluginReleaseStatus
    {
        if ($release->revokedAt->isDefined()) {
            return PluginReleaseStatus::Revoked;
        }

        if ($release->approvedAt->isDefined()) {
            return PluginReleaseStatus::Approved;
        }

        return PluginReleaseStatus::Staged;
    }
}
