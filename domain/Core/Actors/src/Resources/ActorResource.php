<?php

declare(strict_types=1);

namespace Domain\Core\Actors\Resources;

use App\Engine\Data\JournalResource;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * An actor as it is sent out: its id.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class ActorResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<string>  $name
     */
    public function __construct(
        #[Ulid]
        public readonly string $id, public readonly Carbon $createdAt, public readonly Carbon $updatedAt, public readonly Option $name = new None(),
    ) {}
}
