<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The answer to a link to another artifact: where its newest version is played; none for one the person may not see.
 */
#[TypeScript]
final class PlayFollowData extends JournalData
{
    /**
     * @param  Option<PlayData>  $play
     * @param  int  $version
     */
    public function __construct(
        public readonly Option $play = new None(),
        public readonly int $version = 0,
    ) {}
}
