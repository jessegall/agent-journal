<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Support;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Actions\ReaderActionAddress;
use Domain\Plugins\Commands\SwitchPluginOff\SwitchPluginOffCommand;
use Domain\Plugins\Commands\SwitchPluginOn\SwitchPluginOnCommand;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginRelease;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Plugins\Support\ReleaseStanding;
use Domain\Projects\Contracts\ProjectCheckoutContract;
use Domain\Projects\Contracts\ProjectContract;

/**
 * Works out the address the switch of a plugin posts to for one project: off with the grant the page shows, or on with
 * a release and a checkout of the project.
 */
final readonly class PluginSwitches
{
    /**
     * The address that switches the plugin the other way for the project; none while there is no approved release to
     * switch on, or no checkout to work in.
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

        $values = self::checkoutFor($choice, $project)
            ->map(static fn (ProjectCheckoutContract $checkout): array => ['checkout' => $checkout->id]);

        return self::releaseFor($choice, $plugin)
            ->filter(static fn (): bool => $values->isDefined())
            ->map(self::onAddress($choice, ?, $values->getOrElse([])));
    }

    /**
     * The address that switches the plugin on for the project of the choice with the release; the checkout is in the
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
     * The checkout the plugin works in: the one chosen while it is still open, or else the project's own folder, or
     * else the first that is open.
     *
     * @param  ProjectPlugin  $choice
     * @param  ProjectContract  $project
     * @return Option<ProjectCheckoutContract>
     */
    public static function checkoutFor(ProjectPlugin $choice, ProjectContract $project): Option
    {
        $open = $project->openCheckouts();

        $chosen = array_filter(
            $open,
            static fn (ProjectCheckoutContract $checkout): bool => $checkout->id === $choice->checkout_id,
        );

        $folders = array_filter(
            $open,
            static fn (ProjectCheckoutContract $checkout): bool => $checkout->isProjectFolder(),
        );

        return Option::fromValue([...$chosen, ...$folders, ...$open][0] ?? null);
    }
}
