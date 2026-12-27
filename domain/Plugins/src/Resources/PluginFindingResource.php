<?php

declare(strict_types=1);

namespace Domain\Plugins\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Plugins\Models\PluginCheckRun;

/**
 * One finding of a check run: the rule, the place in a file and what the checker says about it.
 */
#[Generated('resource-shapes')]
final class PluginFindingResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $runId
     * @param  int  $position
     * @param  string  $rule
     * @param  string  $path
     * @param  int  $line
     * @param  string  $text
     * @param  string  $folder
     * @param  Option<PluginCheckRunResource>  $root
     */
    public function __construct(
        public readonly string $id,
        public readonly string $runId,
        public readonly int $position,
        public readonly string $rule,
        public readonly string $path,
        public readonly int $line,
        public readonly string $text,
        public readonly string $folder,
        #[RelatedResourceOf(PluginCheckRun::class)]
        public readonly Option $root,
    ) {}
}
