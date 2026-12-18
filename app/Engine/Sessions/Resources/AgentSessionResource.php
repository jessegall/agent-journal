<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use App\Engine\Drivers\Casts\DriverKeyTransformer;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Data\ProgramImageData;
use App\Engine\Options\Option;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\WithTransformer;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * An actor's session as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class AgentSessionResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  string  $providerSessionId
     * @param  class-string<Driver>  $driver
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<ProgramImageData>  $programImage
     * @param  int  $version
     */
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly string $providerSessionId,
        #[WithTransformer(DriverKeyTransformer::class)]
        public readonly string $driver,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly Option $programImage,
        public readonly int $version,
    ) {}
}
