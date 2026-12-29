<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use Domain\Plugins\Commands\RestoreProjectPlugin\RestoreProjectPluginCommand;
use Domain\Plugins\Http\Support\PluginSwitches;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginRelease;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Plugins\Support\ReleaseStanding;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The release a project uses, and the one it used before its last update with the action that goes back to it.
 */
#[TypeScript]
final class ProjectPluginReleaseData extends JournalData
{
    /**
     * @param  string  $version
     * @param  Option<string>  $previous  none while there is none to go back to, or for anyone but an owner
     * @param  Option<PageActionData>  $restore  goes back to the previous one
     * @param  Option<PluginLineData>  $update  the newer release the viewer can move the project to
     */
    public function __construct(
        public readonly string $version,
        public readonly Option $previous,
        public readonly Option $restore,
        public readonly Option $update,
    ) {}

    /**
     * The release of the project, the one an owner can go back to and the newer one the viewer can move it to.
     */
    public static function of(
        ProjectPlugin $choice,
        PluginRelease $release,
        Plugin $plugin,
        bool $isOwner,
    ): self {
        $previous = $choice->findPreviousRelease()
            ->filter(static fn (PluginRelease $earlier): bool => $isOwner && $earlier->isUsable());

        $update = self::updateFor($choice, $plugin, $isOwner);

        return self::from([
            'version' => $release->version,
            'previous' => $previous->map(static fn (PluginRelease $earlier): string => $earlier->version),
            'restore' => $previous->map(self::restoreOf($choice, ?)),
            'update' => $update->map(static fn (PluginRelease $newer): PluginLineData => PluginLineData::from([
                'name' => $newer->version,
                'line' => StateLabelData::fromPluginReleaseStatus($newer->status())->label,
                'href' => PluginSwitches::updateAddress($choice, $newer),
            ])),
        ]);
    }

    /**
     * The action that goes back to the earlier release, which asks first, as the settings go back with it.
     */
    private static function restoreOf(ProjectPlugin $choice, PluginRelease $earlier): PageActionData
    {
        $label = __('plugins.release_line.restore');

        $restore = PageActionData::ofCommand($label, RestoreProjectPluginCommand::class, $choice->plugin_id, [
            'projectPlugin' => $choice->id,
            'seenRevision' => $choice->grant_revision,
            'notice' => __('plugins.notices.restored', ['version' => $earlier->version]),
        ]);

        return $restore
            ->withConfirm(__('plugins.release_line.restore_question', ['version' => $earlier->version]))
            ->withConfirmLine(__('plugins.release_line.restore_line'))
            ->asDangerous();
    }

    /**
     * The newer release the viewer can move the project to: an owner approves it with the update, anyone else needs it
     * approved.
     *
     * @param  ProjectPlugin  $choice
     * @param  Plugin  $plugin
     * @param  bool  $isOwner
     * @return Option<PluginRelease>
     */
    private static function updateFor(ProjectPlugin $choice, Plugin $plugin, bool $isOwner): Option
    {
        $standing = ReleaseStanding::of($plugin);

        if ($isOwner) {
            return $standing->updateFor($choice);
        }

        return $standing->approvedUpdateFor($choice);
    }
}
