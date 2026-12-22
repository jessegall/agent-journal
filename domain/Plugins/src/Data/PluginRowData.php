<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One plugin in the list: its name and source, the release that counts now, how many projects use it, its last check,
 * and what it waits for, such as Review, with the page that does it.
 */
#[TypeScript]
final class PluginRowData extends JournalData
{
    /**
     * @param  string  $id
     * @param  string  $name
     * @param  string  $source
     * @param  string  $version
     * @param  string  $projects
     * @param  StateLabelData  $state
     * @param  Option<PluginStepData>  $step  none while the plugin waits for nothing
     * @param  string  $href
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $name,
        public readonly string $source,
        public readonly string $version,
        public readonly string $projects,
        public readonly StateLabelData $state,
        public readonly Option $step,
        public readonly string $href,
    ) {}
}
