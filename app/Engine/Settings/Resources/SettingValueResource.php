<?php

declare(strict_types=1);

namespace App\Engine\Settings\Resources;

use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Resource;

/**
 * A setting's stored value as it is sent out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class SettingValueResource extends Resource
{
    public function __construct(public readonly string $key, public readonly string|int|bool $value) {}
}
