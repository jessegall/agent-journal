<?php

declare(strict_types=1);

namespace App\Engine\Health\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * How many commands one agent started on one machine, as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class AgentActivityResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  Option<string>  $ownerId
     * @param  Option<string>  $machineId
     * @param  string  $actorId
     * @param  array<int, int>  $intervals
     * @param  Carbon  $updatedAt
     */
    public function __construct(
        public readonly string $id,
        public readonly Option $ownerId,
        public readonly Option $machineId,
        public readonly string $actorId,
        public readonly array $intervals,
        public readonly Carbon $updatedAt,
    ) {}
}
