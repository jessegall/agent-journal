<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The answer to a press on Play: the one-time code of the door's page, or a line on why there is none yet.
 */
#[TypeScript]
final class PlayAskData extends JournalData
{
    /**
     * @param  Option<string>  $ticket
     * @param  Option<string>  $line
     */
    public function __construct(
        public readonly Option $ticket = new None(),
        public readonly Option $line = new None(),
    ) {}
}
