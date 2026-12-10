<?php

declare(strict_types=1);

namespace App\Deprecated\Settings\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Where a setting or group lives: its owner, its key there, and both joined as owner.key for display only.
 *
 * @deprecated
 */
#[TypeScript]
final class SettingIdentityData extends Data
{
    public function __construct(
        public readonly string $owner,
        public readonly string $key,
        public readonly string $canonicalKey,
    ) {}

    public static function of(string $owner, string $key): self
    {
        return self::from(['owner' => $owner, 'key' => $key, 'canonicalKey' => "{$owner}.{$key}"]);
    }
}
