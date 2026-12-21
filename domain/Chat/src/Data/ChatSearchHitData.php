<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A record shown under a journal search, with the address it opens.
 */
#[TypeScript]
final class ChatSearchHitData extends JournalData
{
    /**
     * @param  string  $title
     * @param  Option<string>  $href
     */
    public function __construct(
        public readonly string $title,
        public readonly Option $href = new None(),
    ) {}
}
