<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use App\Engine\Options\Option;
use Domain\Plugins\Enums\PluginSourceType;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Regex;

/**
 * The plugin an agent proposes: where its files are, and why it wants it.
 */
final class CreatePluginProposalData extends CommandData
{
    /**
     * @param  PluginSourceType  $source
     * @param  string  $location
     * @param  string  $reason
     * @param  Option<string>  $revision
     * @param  Option<string>  $commit
     */
    public function __construct(
        public readonly PluginSourceType $source,
        #[Trimmed]
        #[Max(380)]
        public readonly string $location,
        #[Trimmed]
        #[Max(500)]
        public readonly string $reason,
        #[Max(120), Regex('/^[A-Za-z0-9][A-Za-z0-9._+\/-]*$/')]
        public readonly Option $revision,
        #[Regex('/^[0-9a-f]{40}$/')]
        public readonly Option $commit,
    ) {}

    /**
     * What is staged for it.
     */
    public function toSource(): StagePluginReleaseData
    {
        return StagePluginReleaseData::new($this->source, $this->location, $this->revision, $this->commit);
    }
}
