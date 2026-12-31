<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Who has the places an agent waits for, and the way to more of them.
 */
#[TypeScript]
final class AgentPlaceData extends JournalData
{
    /**
     * @param  string  $line
     * @param  Option<PageActionData>  $action  none for a user who may not change the number
     */
    public function __construct(
        public readonly string $line,
        #[WithCastAndTransformer(OptionCast::class, PageActionData::class)]
        public readonly Option $action,
    ) {}
}
