<?php

declare(strict_types=1);

namespace App\Deprecated\Settings\Dtos;

use App\Deprecated\Bus\Support\Validation\ValidationOnRead;
use App\Deprecated\Settings\SettingKey;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Regex;
use Spatie\LaravelData\Dto;

/**
 * The address of one settings group: its owner and its key there. A well-formed address grants nothing; the handler
 * checks who may change it and that it is registered.
 *
 * @deprecated
 */
#[ValidationOnRead]
final class GroupReference extends Dto
{
    public function __construct(
        public readonly string $owner,
        #[Regex(SettingKey::KEY_PATTERN), Max(SettingKey::KEY_CHARACTERS)]
        public readonly string $key,
    ) {}

    /**
     * The reference a caller named, refused unless it has an owner and its key is a local setting key.
     */
    public static function read(string $owner, string $key): self
    {
        return self::validateAndCreate(['owner' => $owner, 'key' => $key]);
    }
}
