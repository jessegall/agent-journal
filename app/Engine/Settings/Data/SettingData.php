<?php

declare(strict_types=1);

namespace App\Engine\Settings\Data;

use App\Engine\Data\JournalData;
use App\Engine\Settings\Enums\SettingType;
use App\Engine\Settings\SettingDeclaration;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A setting as it is sent out: its declaration, its value and whether a user changed it.
 */
#[TypeScript]
final class SettingData extends JournalData
{
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly SettingType $type,
        public readonly string|int|bool $value,
        public readonly string|int|bool $default,
        public readonly bool $isChanged,
    ) {}

    /**
     * The declared setting with the value it holds now.
     */
    public static function ofDeclaration(SettingDeclaration $declaration, string|int|bool $value, bool $isChanged): self
    {
        return new self(
            $declaration->key,
            $declaration->label,
            $declaration->type,
            $value,
            $declaration->default,
            $isChanged,
        );
    }
}
