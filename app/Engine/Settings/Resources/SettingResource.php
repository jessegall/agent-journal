<?php

declare(strict_types=1);

namespace App\Engine\Settings\Resources;

use App\Engine\Settings\Enums\SettingType;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A setting as it is sent out: its declaration, its value and whether a person changed it.
 */
#[TypeScript]
final class SettingResource extends Data
{
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly SettingType $type,
        public readonly string|int|bool $value,
        public readonly string|int|bool $default,
        public readonly bool $isChanged,
    ) {}
}
