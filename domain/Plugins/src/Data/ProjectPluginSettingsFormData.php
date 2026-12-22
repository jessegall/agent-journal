<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Domain\Plugins\Enums\CheckRuns;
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
     * @param  list<string>  $paths  empty for every file the checks read
     * @param  list<PluginSettingData>  $fields
     * @param  Option<string>  $href  none until the plugin was on for the project once
     */
    public function __construct(
        public readonly CheckRuns $checkRuns,
        public readonly array $paths,
        #[DataCollectionOf(PluginSettingData::class)]
        public readonly array $fields,
        public readonly int $seenRevision,
        public readonly Option $href,
    ) {}
}
