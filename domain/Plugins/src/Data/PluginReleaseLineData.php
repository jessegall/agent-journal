<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Carbon\CarbonImmutable;
use Domain\Plugins\Enums\PluginReleaseStatus;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One release on the page of a plugin: where it stands and since when, how many projects use it, and what the owner can
 * do with it.
 */
#[TypeScript]
final class PluginReleaseLineData extends JournalData
{
    /**
     * @param  Option<string>  $reviewHref  only for a release that waits for its approval
     * @param  Option<string>  $revokeHref  only for an approved release
     */
    public function __construct(
        public readonly string $id,
        public readonly string $version,
        public readonly PluginReleaseStatus $status,
        public readonly CarbonImmutable $since,
        public readonly int $projects,
        public readonly Option $reviewHref,
        public readonly Option $revokeHref,
    ) {}
}
