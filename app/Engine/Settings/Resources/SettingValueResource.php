<?php

declare(strict_types=1);

namespace App\Engine\Settings\Resources;

use Spatie\LaravelData\Data;

/**
 * A setting's stored value as it is sent out.
 */
final class SettingValueResource extends Data
{
    public function __construct(public readonly string $key, public readonly string|int|bool $value) {}
}
