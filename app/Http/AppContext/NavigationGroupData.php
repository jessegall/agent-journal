<?php

declare(strict_types=1);

namespace App\Http\AppContext;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Enums\Icon;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A group of the side navigation, by the key its places name: a row with an icon that folds its pages away, or a heading
 * without one.
 */
#[TypeScript]
final class NavigationGroupData extends JournalData
{
    /**
     * @param  string  $key
     * @param  string  $label
     * @param  Option<Icon>  $icon
     */
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly Option $icon = new None(),
    ) {}
}
