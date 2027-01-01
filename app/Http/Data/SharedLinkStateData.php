<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The public link a record has, without anything that opens it.
 */
#[TypeScript]
final class SharedLinkStateData extends JournalData
{
    /**
     * @param  string  $origin  the public address it opens at
     * @param  Option<string>  $endsAt  none while the link never ends
     * @param  bool  $asksPassword  whether it opens only with its password
     * @param  bool  $canBeShown  whether its key is kept, so the whole link can be shown again
     * @param  bool  $isBehind  whether the record changed since the page it shows was approved
     */
    public function __construct(
        public readonly string $origin,
        public readonly Option $endsAt,
        public readonly bool $asksPassword,
        public readonly bool $canBeShown,
        public readonly bool $isBehind,
    ) {}
}
