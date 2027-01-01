<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use Domain\Artifacts\Enums\ReleaseState;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A frozen copy under review, as the person approves it.
 */
#[TypeScript]
final class ReleaseReviewData extends JournalData
{
    /**
     * @param  string  $id
     * @param  int  $version
     * @param  string  $origin  the public address a link to it opens at
     * @param  bool  $isMine  whether the person who looks started it
     * @param  ReleaseState  $state
     * @param  Option<string>  $fault  why no copy was made
     * @param  Option<string>  $manifest  the hash of everything that goes out
     * @param  PageActionData  $discard  starts a review in place of this one
     * @param  bool  $isPreviewed  whether the person who looks saw it play
     */
    public function __construct(
        public readonly string $id,
        public readonly int $version,
        public readonly string $origin,
        public readonly bool $isMine,
        public readonly ReleaseState $state,
        public readonly Option $fault,
        public readonly Option $manifest,
        public readonly PageActionData $discard,
        public readonly bool $isPreviewed,
    ) {}
}
