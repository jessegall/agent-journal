<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Plugins\Dto\PluginManifest;
use Domain\Plugins\Dto\PluginProfileDescription;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Profiles\Contracts\ShippedProfileSource;
use Domain\Profiles\ProfilesDomain;
use Override;

/**
 * Gives the profiles of the plugins that are on in some project.
 */
#[RequiresOptionalDomain(ProfilesDomain::class)]
final readonly class PluginProfileSource implements ShippedProfileSource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function profiles(): array
    {
        $choices = ProjectPlugin::queryUnder(Plugin::query())
            ->switchedOn()
            ->with(['release', 'root'])
            ->get()
            ->sortByDesc('release_id')
            ->unique('plugin_id');

        $profiles = [];

        foreach ($choices as $choice) {
            $manifest = PluginManifest::of($choice->release->manifest);
            $pluginKey = $choice->root->key;

            array_push($profiles, ...array_map(
                static fn (PluginProfileDescription $profile): PluginProfile => new PluginProfile(
                    $pluginKey,
                    $manifest->name,
                    $profile,
                ),
                $manifest->profiles,
            ));
        }

        return $profiles;
    }
}
