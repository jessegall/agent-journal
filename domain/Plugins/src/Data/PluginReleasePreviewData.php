<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Domain\Plugins\Enums\PluginReleaseStatus;
use Domain\Plugins\Enums\PluginSourceType;
use Domain\Plugins\Resources\PluginReleaseResource;

/**
 * What an owner reviews of a staged release before approving it, the same for every source: where it came from, the
 * digest to confirm, its files, skills and permissions, and where it stands.
 */
final class PluginReleasePreviewData extends JournalData
{
    /**
     * @param  string  $plugin
     * @param  string  $release
     * @param  string  $key
     * @param  string  $version
     * @param  PluginSourceType  $source
     * @param  string  $location
     * @param  Option<string>  $revision
     * @param  Option<string>  $commit
     * @param  string  $digest  the digest to confirm when approving
     * @param  list<string>  $files
     * @param  list<string>  $skills
     * @param  list<string>  $permissions
     * @param  PluginReleaseStatus  $status
     */
    public function __construct(
        public readonly string $plugin,
        public readonly string $release,
        public readonly string $key,
        public readonly string $version,
        public readonly PluginSourceType $source,
        public readonly string $location,
        public readonly Option $revision,
        public readonly Option $commit,
        public readonly string $digest,
        public readonly array $files,
        public readonly array $skills,
        public readonly array $permissions,
        public readonly PluginReleaseStatus $status,
    ) {}

    /**
     * The preview of a release.
     */
    public static function fromPluginReleaseResource(PluginReleaseResource $release): self
    {
        $files = array_values(array_filter((array) ($release->manifest['files'] ?? []), is_string(...)));
        $skills = array_values(array_filter($files, self::isSkill(...)));

        return new self(
            $release->pluginId,
            $release->id,
            (string) ($release->manifest['key'] ?? ''),
            $release->version,
            $release->sourceType,
            $release->sourceLocation,
            $release->sourceRevision,
            $release->commit,
            $release->digest,
            $files,
            $skills,
            array_values(array_map(strval(...), $release->capabilities)),
            self::statusOf($release),
        );
    }

    /**
     * Whether the path is a skill of the package.
     */
    private static function isSkill(string $path): bool
    {
        return str_starts_with($path, 'skills/');
    }

    /**
     * Where the release stands.
     */
    private static function statusOf(PluginReleaseResource $release): PluginReleaseStatus
    {
        if ($release->revokedAt->isDefined()) {
            return PluginReleaseStatus::Revoked;
        }

        return $release->approvedAt->isDefined() ? PluginReleaseStatus::Approved : PluginReleaseStatus::Staged;
    }
}
