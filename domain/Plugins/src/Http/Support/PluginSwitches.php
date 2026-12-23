<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Support;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Actions\ReaderActionAddress;
use Domain\Plugins\Commands\SwitchPluginOff\SwitchPluginOffCommand;
use Domain\Plugins\Commands\SwitchPluginOn\SwitchPluginOnCommand;
use Domain\Plugins\Data\PluginCheckoutData;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginRelease;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Plugins\Support\ReleaseStanding;
use Domain\Projects\Contracts\ProjectCheckoutContract;
use Domain\Projects\Contracts\ProjectContract;

/**
 * Works out the address the switch of a plugin posts to for one project: off with the grant the page shows, or on with
 * a release and a folder of the project.
 */
final readonly class PluginSwitches
{
    /**
     * The address that switches the plugin the other way for the project; none while there is no approved release to
     * switch on, or no folder to work in.
     *
     * @param  ProjectPlugin  $choice
     * @param  ProjectContract  $project
     * @param  Plugin  $plugin
     * @return Option<string>
     */
    public static function addressOf(ProjectPlugin $choice, ProjectContract $project, Plugin $plugin): Option
    {
        if ($choice->isOn()) {
            $address = ReaderActionAddress::of(SwitchPluginOffCommand::class, $plugin->id, [
                'project' => $project->id,
                'seenRevision' => $choice->grant_revision,
                ...ReaderActionAddress::QUIET,
            ]);

            return new Some($address);
        }

        $values = self::workingFolderFor($choice, $project)->map(self::valuesOf(...));

        return self::releaseFor($choice, $plugin)
            ->filter(static fn (): bool => $values->isDefined())
            ->map(self::onAddress($choice, ?, $values->getOrElse([])));
    }

    /**
     * The address that switches the plugin on for the project of the choice with the release; the folder is in the
     * values, or the page sends the one that is picked.
     *
     * @param  ProjectPlugin  $choice
     * @param  PluginRelease  $release
     * @param  array<string, string>  $values
     * @return string
     */
    public static function onAddress(ProjectPlugin $choice, PluginRelease $release, array $values = []): string
    {
        return ReaderActionAddress::of(SwitchPluginOnCommand::class, $choice->plugin_id, [
            'release' => $release->id,
            'project' => $choice->project_id,
            'seenRevision' => $choice->grant_revision,
            ...$values,
            ...ReaderActionAddress::QUIET,
        ]);
    }

    /**
     * What the switch posts for the folder: its checkout, or nothing for the linked folder.
     *
     * @param  PluginCheckoutData  $workingFolder
     * @return array<string, string>
     */
    private static function valuesOf(PluginCheckoutData $workingFolder): array
    {
        return $workingFolder->id->map(static fn (string $id): array => ['checkoutId' => $id])->getOrElse([]);
    }

    /**
     * The page that compares the project's release with another and moves it there.
     */
    public static function updateAddress(ProjectPlugin $choice, PluginRelease $release): string
    {
        return route('plugins.projects.update', [$choice->plugin_id, $choice->project_id, $release->id]);
    }

    /**
     * The release the project gets: its own while it is approved, or else the newest approved one.
     *
     * @param  ProjectPlugin  $choice
     * @param  Plugin  $plugin
     * @return Option<PluginRelease>
     */
    public static function releaseFor(ProjectPlugin $choice, Plugin $plugin): Option
    {
        $own = $plugin->releases->first(static fn (PluginRelease $release): bool => $release->isUsable()
            && $release->id === $choice->release_id);

        return Option::fromValue($own)->orElse(ReleaseStanding::of($plugin)->newestUsable());
    }

    /**
     * The folder the plugin works in: the one chosen while the project still has it, or else the checkout of the
     * project's own folder, or else the first one there is; none while there is none.
     *
     * @param  ProjectPlugin  $choice
     * @param  ProjectContract  $project
     * @return Option<PluginCheckoutData>
     */
    public static function workingFolderFor(ProjectPlugin $choice, ProjectContract $project): Option
    {
        $workingFolders = self::workingFoldersIn($project);

        $choosable = $choice->exists ? $workingFolders : [];

        $chosen = array_filter(
            $choosable,
            static fn (PluginCheckoutData $workingFolder): bool => $workingFolder->id->isSameAs($choice->checkout_id),
        );

        $folders = array_filter(
            $project->openCheckouts(),
            static fn (ProjectCheckoutContract $checkout): bool => $checkout->isProjectFolder(),
        );

        $projectFolders = array_values(PluginCheckoutData::collect($folders));

        return Option::fromValue([...$chosen, ...$projectFolders, ...$workingFolders][0] ?? null);
    }

    /**
     * Every folder a plugin can work in for the project: its open checkouts, the oldest first, and then the folder on a
     * machine it is linked to.
     *
     * @param  ProjectContract  $project
     * @return list<PluginCheckoutData>
     */
    public static function workingFoldersIn(ProjectContract $project): array
    {
        $checkouts = array_values(PluginCheckoutData::collect($project->openCheckouts()));
        $linked = $project->linkedFolder()->map(PluginCheckoutData::fromLinkedFolder(...));

        return [...$checkouts, ...$linked];
    }
}
