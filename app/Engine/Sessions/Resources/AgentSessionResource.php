<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Resources;

use App\Engine\Data\JournalResource;
use App\Engine\Drivers\Casts\DriverKeyTransformer;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Data\ProgramImageData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\Attributes\ExternalId;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Attributes\WithTransformer;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * An actor's session as it is sent out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class AgentSessionResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  class-string<Driver>  $driver
     * @param  string  $providerSessionId
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  int  $version
     * @param  Option<ProgramImageData>  $programImage
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $actorId,
        #[WithTransformer(DriverKeyTransformer::class)]
        public readonly string $driver,
        #[ExternalId('the driver')]
        public readonly string $providerSessionId,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly int $version,
        public readonly Option $programImage = new None(),
    ) {}
}
