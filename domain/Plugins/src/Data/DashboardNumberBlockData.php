<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Plugins\Enums\DashboardBlockType;
use Domain\Plugins\Enums\DashboardTone;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One value with its label, and a note or the day it counts from.
 */
#[TypeScript]
final class DashboardNumberBlockData extends DashboardBlockData
{
    #[Computed]
    #[Override]
    #[LiteralTypeScriptType("'".DashboardBlockType::Number->value."'")]
    public DashboardBlockType $type {
        get => DashboardBlockType::Number;
    }

    /**
     * @param  string  $label
     * @param  Option<float|int|string>  $value
     * @param  Option<string>  $note
     * @param  Option<string>  $since  a day, as year-month-day
     * @param  Option<DashboardTone>  $tone
     * @param  Option<string>  $open  the key of the page it opens
     */
    public function __construct(
        public readonly string $label,
        public readonly Option $value = new None(),
        public readonly Option $note = new None(),
        public readonly Option $since = new None(),
        public readonly Option $tone = new None(),
        public readonly Option $open = new None(),
    ) {}
}
