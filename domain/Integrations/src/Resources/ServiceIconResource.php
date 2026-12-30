<?php

declare(strict_types=1);

namespace Domain\Integrations\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Integrations\Enums\ImageType;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * The icon of a service as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class ServiceIconResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $host
     * @param  Option<ImageType>  $type
     * @param  Option<string>  $content
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<Carbon>  $soughtAt
     */
    public function __construct(
        public readonly string $id,
        public readonly string $host,
        public readonly Option $type,
        public readonly Option $content,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly Option $soughtAt,
    ) {}
}
