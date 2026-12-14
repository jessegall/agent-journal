<?php

declare(strict_types=1);

namespace App\Engine\Settings;

use App\Engine\Settings\Enums\SettingType;

/**
 * A setting a domain reads: its key, its label, its type and its default.
 */
final readonly class SettingDeclaration
{
    public function __construct(
        public string $key,
        public string $label,
        public SettingType $type,
        public string|int|bool $default,
        public bool $isForUsers = false,
    ) {}
}
