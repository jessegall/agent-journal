<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Enums\Icon;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What a permission lets a release do, with where it does it.
 */
#[TypeScript]
final class PluginRightData extends JournalData
{
    /**
     * @param  string  $label
     * @param  Option<string>  $line
     * @param  Icon  $icon
     */
    public function __construct(
        public readonly string $label,
        public readonly Option $line,
        public readonly Icon $icon,
    ) {}

    /**
     * A right to read what a project holds.
     */
    public static function reading(string $label, string $line): self
    {
        return self::from([
            'label' => $label,
            'line' => $line,
            'icon' => Icon::Documents,
        ]);
    }
}
