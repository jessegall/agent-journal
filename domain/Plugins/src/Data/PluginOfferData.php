<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Domain\Plugins\Enums\PluginSourceType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A release the owner can take to its review: its name, a line about it, whether the journal holds it already, and the
 * source it is staged from.
 */
#[TypeScript]
final class PluginOfferData extends JournalData
{
    /**
     * @param  string  $name
     * @param  string  $line
     * @param  bool  $isInstalled
     * @param  PluginSourceType  $source
     * @param  string  $location
     * @param  Option<string>  $revision
     * @param  Option<string>  $commit
     */
    public function __construct(
        public readonly string $name,
        public readonly string $line,
        public readonly bool $isInstalled,
        public readonly PluginSourceType $source,
        public readonly string $location,
        public readonly Option $revision,
        public readonly Option $commit,
    ) {}
}
