<?php

declare(strict_types=1);

namespace App\Engine\Settings\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One of the values a setting can be given, with its name.
 */
#[TypeScript]
final class SettingChoiceData extends JournalData
{
    public function __construct(
        public readonly string $value,
        public readonly string $label,
    ) {}

    /**
     * The value under the name.
     */
    public static function of(string $value, string $label): self
    {
        return self::from([
            'value' => $value,
            'label' => $label,
        ]);
    }
}
