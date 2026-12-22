<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The release a project uses, and the one it used before its last update with the address that goes back to
 * it.
 */
#[TypeScript]
final class ProjectPluginReleaseData extends JournalData
{
    /**
     * @param  Option<PluginLineData>  $previous  none while there is none to go back to, or for anyone but an owner
     * @param  Option<PluginLineData>  $update  the newer release the viewer can move the project to
     */
    public function __construct(
        public readonly string $version,
        public readonly Option $previous,
        public readonly Option $update,
    ) {}
}
