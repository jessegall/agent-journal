<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\Data\PageActionData;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A service that could give the journal a public address, with the one button to press for it.
 */
#[TypeScript]
final class ArtifactTunnelData extends JournalData
{
    /**
     * @param  string  $key
     * @param  string  $name
     * @param  Icon  $icon
     * @param  string  $state  how it stands
     * @param  Option<PageActionData>  $action  none while there is nothing to press
     * @param  Option<string>  $opens  what else opens with it
     * @param  Option<string>  $caution  what to know about its address
     */
    public function __construct(
        public readonly string $key,
        public readonly string $name,
        public readonly Icon $icon,
        public readonly string $state,
        #[WithCastAndTransformer(OptionCast::class, PageActionData::class)]
        public readonly Option $action,
        public readonly Option $opens,
        public readonly Option $caution,
    ) {}
}
