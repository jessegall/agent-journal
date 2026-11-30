<?php

declare(strict_types=1);

namespace App\Web\Data;

use Illuminate\Support\Str;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class WindowSelection extends Data
{
    public const string FLASH_KEY = 'windowSelection';

    public function __construct(
        public readonly string $instance,
        public readonly string $field,
        public readonly string $value,
        public readonly string $openingId,
    ) {}

    public static function opening(string $instance, string $field, string $value): self
    {
        return self::from([
            'instance' => $instance,
            'field' => $field,
            'value' => $value,
            'openingId' => (string) Str::uuid(),
        ]);
    }
}
