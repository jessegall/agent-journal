<?php

declare(strict_types=1);

namespace App\Engine\Settings\Resources;

use App\Engine\Data\JournalResource;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A setting's stored value as it is sent out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class SettingValueResource extends JournalResource
{
    public function __construct(public readonly string $key, public readonly string|int|bool $value) {}
}
