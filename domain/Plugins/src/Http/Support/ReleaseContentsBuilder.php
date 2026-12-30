<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Enums\Icon;
use Domain\Plugins\Data\PluginCheckData;
use Domain\Plugins\Data\PluginContentsData;
use Domain\Plugins\Data\PluginFactData;
use Domain\Plugins\Data\PluginRightData;
use Domain\Plugins\Dto\PluginManifest;
use Domain\Plugins\Models\PluginRelease;
use Illuminate\Support\Str;

/**
 * Puts what a release holds in the words and lines of a page. Everything the package wrote itself stays plain text.
 */
final readonly class ReleaseContentsBuilder
{
    /**
     * What the release brings: what it may do, its checks, its skills, the tools it adds and its details.
     */
    public static function contentsOf(PluginRelease $release): PluginContentsData
    {
        $manifest = PluginManifest::of($release->manifest);
        $checks = [];

        foreach ($manifest->checks as $id => $paths) {
            $checks[] = PluginCheckData::from([
                'id' => (string) $id,
                'paths' => $paths,
            ]);
        }

        $rights = array_map(self::rightWith(?, $manifest->checkImageName()), $release->capabilities);

        return PluginContentsData::from([
            'rights' => $rights,
            'checks' => $checks,
            'skills' => array_map(self::skillOf(...), $manifest->skills()),
            'tools' => $manifest->tools,
            'details' => self::detailsOf($release, $manifest->files),
        ]);
    }

    /**
     * The name of a skill file, without its folder and its ending.
     */
    public static function skillOf(string $path): string
    {
        return Str::of($path)->after('skills/')->chopEnd('.md')->chopEnd('/SKILL')->toString();
    }

    /**
     * What a permission lets the release do, with the name of the image for the one that runs it.
     *
     * @param  string  $permission
     * @param  Option<string>  $image
     * @return PluginRightData
     */
    private static function rightWith(string $permission, Option $image = new None()): PluginRightData
    {
        if ($permission !== PluginManifest::IMAGE_PERMISSION) {
            return self::rightOf($permission);
        }

        return PluginRightData::from([
            'label' => __('plugins.rights.own_image'),
            'line' => $image,
            'icon' => Icon::Command,
        ]);
    }

    /**
     * What a permission lets the release do.
     */
    public static function rightOf(string $permission): PluginRightData
    {
        return match ($permission) {
            'project.read' => PluginRightData::from([
                'label' => __('plugins.rights.read'),
                'line' => __('plugins.rights.read_line'),
                'icon' => Icon::Documents,
            ]),
            'project.read-named' => PluginRightData::from([
                'label' => __('plugins.rights.read_named'),
                'line' => __('plugins.rights.read_named_line'),
                'icon' => Icon::Documents,
            ]),
            'checks.run' => PluginRightData::from([
                'label' => __('plugins.rights.check'),
                'line' => __('plugins.rights.check_line'),
                'icon' => Icon::Done,
            ]),
            PluginManifest::IMAGE_PERMISSION => PluginRightData::from([
                'label' => __('plugins.rights.own_image'),
                'icon' => Icon::Command,
            ]),
            'skills.publish' => PluginRightData::from([
                'label' => __('plugins.rights.share'),
                'line' => __('plugins.rights.share_line'),
                'icon' => Icon::Book,
            ]),
            'tools.run' => PluginRightData::from([
                'label' => __('plugins.rights.tools'),
                'line' => __('plugins.rights.tools_line'),
                'icon' => Icon::Toolbox,
            ]),
            'dashboard.show' => PluginRightData::from([
                'label' => __('plugins.rights.dashboard'),
                'line' => __('plugins.rights.dashboard_line'),
                'icon' => Icon::Records,
            ]),
            'profiles.publish' => PluginRightData::from([
                'label' => __('plugins.rights.profiles'),
                'line' => __('plugins.rights.profiles_line'),
                'icon' => Icon::Agents,
            ]),
            default => PluginRightData::from([
                'label' => $permission,
                'icon' => Icon::Lock,
            ]),
        };
    }

    /**
     * The value of a setting in words.
     *
     * @param  mixed  $value
     * @return list<string>
     */
    public static function valueLines(mixed $value): array
    {
        return match (true) {
            is_bool($value) => [$value ? __('plugins.values.on') : __('plugins.values.off')],
            Option::fromValue($value)->isEmpty(), $value === [] => [__('plugins.values.none')],
            is_array($value) => array_values(array_map(strval(...), $value)),
            default => [(string) $value],
        };
    }

    /**
     * The address or name the release came from, with the tag or branch and the exact commit of a repository.
     *
     * @param  PluginRelease  $release
     * @return list<PluginFactData>
     */
    public static function originOf(PluginRelease $release): array
    {
        return [
            ...PluginFactData::listOf(__('plugins.facts.source'), [$release->source_location]),
            ...PluginFactData::listOf(__('plugins.facts.revision'), $release->source_revision),
            ...PluginFactData::listOf(__('plugins.facts.commit'), $release->commit),
        ];
    }

    /**
     * Where the release came from, its exact copy and its files.
     *
     * @param  PluginRelease  $release
     * @param  list<string>  $files
     * @return list<PluginFactData>
     */
    private static function detailsOf(PluginRelease $release, array $files): array
    {
        return [
            ...self::originOf($release),
            ...PluginFactData::listOf(__('plugins.facts.digest'), [$release->digest]),
            ...PluginFactData::listOf(__('plugins.facts.files'), $files),
        ];
    }
}
