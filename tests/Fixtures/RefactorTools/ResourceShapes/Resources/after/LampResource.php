<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ResourceShapes\Resources;

use App\Engine\Data\JournalResource;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use App\Engine\Options\Option;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Tests\Fixtures\RefactorTools\ResourceShapes\Models\Bulb;
use App\Engine\Data\Attributes\RelatedResourceOf;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use App\Engine\Attributes\Generated;

#[Generated('resource-shapes')]
final class LampResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $name
     * @param  Option<string>  $label
     * @param  Carbon  $createdAt
     * @param  Collection<int, BulbResource>  $bulbs
     * @param  string  $shownName
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $name,
        public readonly Option $label,
        public readonly Carbon $createdAt,
        #[RelatedResourceOf(Bulb::class)]
        #[DataCollectionOf(BulbResource::class)]
        public readonly Collection $bulbs,
        public readonly string $shownName,
    ) {}
}
