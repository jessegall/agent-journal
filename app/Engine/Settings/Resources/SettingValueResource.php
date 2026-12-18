<?php

declare(strict_types=1);

namespace App\Engine\Settings\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A setting's stored value as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class SettingValueResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $key
     * @param  string|int|bool|list<int>  $value
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     */
    public function __construct(
        public readonly string $id,
        public readonly string $key,
        public readonly string|int|bool|array $value,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
    ) {}
}
