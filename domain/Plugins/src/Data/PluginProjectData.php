<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One project on the page of a plugin: whether the plugin is on there, its release and when its checks run, its last
 * check, and the address its switch posts to.
 */
#[TypeScript]
final class PluginProjectData extends JournalData
{
    /**
     * @param  Option<StateLabelData>  $state  the last check; none while there is none or the plugin is off
     * @param  Option<string>  $switchHref  none for a project the plugin cannot be switched on for
     * @param  Option<string>  $updateHref  the comparison with a newer release; none while there is none
     */
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly string $line,
        public readonly bool $isOn,
        public readonly Option $state,
        public readonly Option $switchHref,
        public readonly string $href,
        public readonly Option $updateHref,
    ) {}
}
