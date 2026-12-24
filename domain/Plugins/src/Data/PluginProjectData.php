<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Domain\Plugins\Http\Support\PluginSwitches;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Plugins\Support\ReleaseStanding;
use Domain\Projects\Contracts\ProjectContract;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One project on the page of a plugin: whether the plugin is on there, its release and when its checks run, its last
 * check, and the address its switch posts to.
 */
#[TypeScript]
final class PluginProjectData extends JournalData
{
    /**
     * @param  string  $id
     * @param  string  $name
     * @param  string  $line
     * @param  bool  $isOn
     * @param  Option<StateLabelData>  $state  the last check; none while there is none or the plugin is off
     * @param  Option<string>  $switchHref  none for a project the plugin cannot be switched on for
     * @param  string  $href
     * @param  Option<string>  $updateHref  the comparison with a newer release; none while there is none
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $name,
        public readonly string $line,
        public readonly bool $isOn,
        public readonly Option $state,
        public readonly Option $switchHref,
        public readonly string $href,
        public readonly Option $updateHref,
    ) {}

    /**
     * The line of one project.
     *
     * @param  ProjectPlugin  $choice
     * @param  ProjectContract  $project
     * @param  Plugin  $plugin
     * @param  ReleaseStanding  $standing
     * @param  Option<PluginCheckRun>  $lastRun
     * @return self
     */
    public static function of(
        ProjectPlugin $choice,
        ProjectContract $project,
        Plugin $plugin,
        ReleaseStanding $standing,
        Option $lastRun,
    ): self {
        $isOn = $choice->isOn();
        $version = (string) $plugin->releases->firstWhere('id', $choice->release_id)?->version;

        if ($isOn) {
            $line = "{$version} · {$choice->check_runs->label()}";
        } else {
            $line = __('plugins.values.off');
        }

        return self::from([
            'id' => $project->id,
            'name' => $project->name,
            'line' => $line,
            'isOn' => $isOn,
            'state' => $lastRun->filter(static fn (): bool => $isOn)->map(StateLabelData::fromPluginCheckRun(...)),
            'switchHref' => PluginSwitches::addressOf($choice, $project, $plugin),
            'href' => route('plugins.projects.show', [$plugin->id, $project->id]),
            'updateHref' => $standing->updateFor($choice)->map(
                PluginSwitches::updateAddress($choice, ?),
            ),
        ]);
    }
}
