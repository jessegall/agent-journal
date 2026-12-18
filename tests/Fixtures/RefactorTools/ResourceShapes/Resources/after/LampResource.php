<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ResourceShapes\Resources;

use App\Engine\Data\JournalResource;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use App\Engine\Options\Option;
use App\Engine\Options\None;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;

final class LampResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $name
     * @param  Carbon  $createdAt
     * @param  string  $shownName
     * @param  Option<string>  $label
     * @param  Collection<int, BulbResource>  $bulbs
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $name,
        public readonly Carbon $createdAt,
        public readonly string $shownName,
        public readonly Option $label = new None(),
        #[DataCollectionOf(BulbResource::class)]
        public readonly Collection $bulbs = new Collection(),
    ) {}
}
