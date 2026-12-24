<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Domain\Plugins\Dto\PluginManifest;
use Domain\Plugins\Enums\CheckRuns;
use Domain\Plugins\Enums\WholeChecks;
use Domain\Plugins\Models\PluginRelease;
use Domain\Plugins\Models\ProjectPlugin;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What of a project's plugin is edited in place: when its checks run, the files they are narrowed to and the settings
 * its release declares, with the grant they were read on and where a change is sent.
 */
#[TypeScript]
final class ProjectPluginSettingsFormData extends JournalData
{
    /**
     * @param  CheckRuns  $checkRuns
     * @param  WholeChecks  $wholeChecks
     * @param  list<string>  $paths  empty for every file the checks read
     * @param  list<PluginSettingData>  $fields
     * @param  int  $seenRevision
     * @param  Option<string>  $href  none until the plugin was on for the project once
     */
    public function __construct(
        public readonly CheckRuns $checkRuns,
        public readonly WholeChecks $wholeChecks,
        public readonly array $paths,
        #[DataCollectionOf(PluginSettingData::class)]
        public readonly array $fields,
        public readonly int $seenRevision,
        public readonly Option $href,
    ) {}

    /**
     * What is edited in place, with the value each setting has now.
     */
    public static function of(ProjectPlugin $choice, PluginRelease $release): self
    {
        $fields = [];

        foreach (PluginManifest::of($release->manifest)->settings as $key => $field) {
            $fields[] = PluginSettingData::from([
                'key' => $key,
                'type' => $field->type,
                'value' => $choice->settings[$key] ?? $field->default,
                'choices' => $field->choices,
            ]);
        }

        return self::from([
            'checkRuns' => $choice->check_runs,
            'wholeChecks' => $choice->whole_checks,
            'paths' => $choice->eligible_paths,
            'fields' => $fields,
            'seenRevision' => $choice->grant_revision,
            'href' => Option::when(
                $choice->exists,
                static fn (): string => route('plugins.projects.settings', [$choice->plugin_id, $choice->project_id]),
            ),
        ]);
    }
}
