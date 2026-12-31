<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A plugin on the page of one project: whether it is on, what is edited in place, its last checks, its release and,
 * for an owner of the journal, who may change it.
 */
#[TypeScript]
final class ProjectPluginPageData extends JournalData
{
    /**
     * @param  string  $name
     * @param  string  $project
     * @param  bool  $isOn
     * @param  string  $checkLabel  the words on the button that starts a check
     * @param  Option<string>  $switchHref  none for a viewer who may not switch it, or while it cannot be switched on
     * @param  Option<string>  $startHref  where a check is started; none while the plugin is off or needs an update
     * @param  Option<string>  $updateHref  where the plugin is updated; only while it is on and needs that to scan
     * @param  ProjectPluginSettingsFormData  $settings
     * @param  PluginFoldersData  $folders
     * @param  list<PluginRunLineData>  $runs
     * @param  ProjectPluginReleaseData  $release
     * @param  Option<ProjectPluginReviewFormData>  $review  none while nobody can review its checks, and for a viewer who does not own the journal
     * @param  Option<ProjectPluginAccessFormData>  $access  none for a viewer who does not own the journal
     */
    public function __construct(
        public readonly string $name,
        public readonly string $project,
        public readonly bool $isOn,
        public readonly string $checkLabel,
        public readonly Option $switchHref,
        public readonly Option $startHref,
        public readonly Option $updateHref,
        public readonly ProjectPluginSettingsFormData $settings,
        public readonly PluginFoldersData $folders,
        #[DataCollectionOf(PluginRunLineData::class)]
        public readonly array $runs,
        public readonly ProjectPluginReleaseData $release,
        public readonly Option $review,
        public readonly Option $access,
    ) {}
}
