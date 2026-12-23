<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use Domain\Plugins\Dto\PluginManifest;
use Domain\Plugins\Models\PluginRelease;

/**
 * What changes when a project moves from its release to another: both versions and digests, the skills, permissions,
 * checks, file patterns and settings that are added or dropped, the project's settings that would not fit, and whether
 * the move can be applied at all. Permissions are compared with those the project holds.
 */
final class ReleaseComparisonData extends JournalData
{
    /**
     * The protocol of checks the journal speaks.
     */
    public const int PROTOCOL_VERSION = 1;

    /**
     * @param  ReleaseVersionData  $from
     * @param  ReleaseVersionData  $to
     * @param  ListChangeData  $skills
     * @param  ListChangeData  $permissions
     * @param  ListChangeData  $checks
     * @param  ListChangeData  $paths
     * @param  ListChangeData  $settings
     * @param  list<string>  $misfitSettings  the keys of the project's settings the new release does not accept
     * @param  bool  $isCompatible
     */
    public function __construct(
        public readonly ReleaseVersionData $from,
        public readonly ReleaseVersionData $to,
        public readonly ListChangeData $skills,
        public readonly ListChangeData $permissions,
        public readonly ListChangeData $checks,
        public readonly ListChangeData $paths,
        public readonly ListChangeData $settings,
        public readonly array $misfitSettings,
        public readonly bool $isCompatible,
    ) {}

    /**
     * The comparison of a project's release, with the permissions and settings it holds, and the candidate.
     *
     * @param  PluginRelease  $current
     * @param  PluginRelease  $candidate
     * @param  list<string>  $grant
     * @param  array<string, mixed>  $settings
     * @return self
     */
    public static function of(PluginRelease $current, PluginRelease $candidate, array $grant, array $settings): self
    {
        $before = PluginManifest::of($current->manifest);
        $after = PluginManifest::of($candidate->manifest);
        $permissions = array_values(array_map(strval(...), $candidate->capabilities));
        $misfits = $after->misfitsOf($settings);
        $isCompatible = $after->protocolVersion === self::PROTOCOL_VERSION && $misfits === [];
        $skills = ListChangeData::between($before->skills(), $after->skills());
        $checks = ListChangeData::between($before->checkIds(), $after->checkIds());
        $paths = ListChangeData::between($before->paths(), $after->paths());
        $declared = ListChangeData::between($before->settingKeys(), $after->settingKeys());

        return self::from([
            'from' => [
                'version' => $current->version,
                'digest' => $current->digest,
            ],
            'to' => [
                'version' => $candidate->version,
                'digest' => $candidate->digest,
            ],
            'skills' => $skills,
            'permissions' => ListChangeData::between($grant, $permissions),
            'checks' => $checks,
            'paths' => $paths,
            'settings' => $declared,
            'misfitSettings' => $misfits,
            'isCompatible' => $isCompatible,
        ]);
    }

    /**
     * Whether the move asks for a permission the project does not hold, or lets a check read more files.
     */
    public function isGrantExpanded(): bool
    {
        return $this->permissions->isGrown() || $this->paths->isGrown();
    }
}
