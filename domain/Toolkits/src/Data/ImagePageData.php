<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\Attributes\Buildable;
use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Data\ReaderStateData;
use Domain\Toolkits\Data\Builders\ImagePageDataBuilder;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the page of an image shows of it: its state, the records that use it, its toolkits and what changed since its
 * last Build, and its last test of a tool.
 */
#[Buildable]
#[TypeScript]
final class ImagePageData extends JournalData
{
    use ImagePageDataBuilder;

    /**
     * @param  string  $name
     * @param  ReaderStateData  $state
     * @param  string  $facts
     * @param  list<string>  $usedBy
     * @param  list<string>  $toolkitKeys  the keys of its toolkits, by their names
     * @param  list<string>  $changes  each toolkit added or taken out since the last Build, as + or − and its name
     * @param  list<string>  $builtKeys  the keys of the toolkits of the last Build, which Undo puts back
     * @param  bool  $canBuild
     * @param  bool  $isBuilding
     * @param  Option<string>  $failure
     * @param  Option<string>  $retryHref
     * @param  Option<CustomToolData>  $failedTool  the custom tool to edit after the failed build
     * @param  Option<ImageTestData>  $test
     */
    public function __construct(
        public readonly string $name,
        public readonly ReaderStateData $state,
        public readonly string $facts,
        public readonly array $usedBy,
        public readonly array $toolkitKeys,
        public readonly array $changes,
        public readonly array $builtKeys,
        public readonly bool $canBuild,
        public readonly bool $isBuilding,
        public readonly Option $failure,
        public readonly Option $retryHref,
        public readonly Option $failedTool,
        public readonly Option $test,
    ) {}
}
