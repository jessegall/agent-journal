<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ResourceShapes\Resources;

use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Tests\Fixtures\RefactorTools\ResourceShapes\Models\Bulb;

final class LampResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $name  as the shop gives it
     * @param  string  $shownName
     * @param  Option<BulbResource>  $spareBulb
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $name,
        public readonly string $shownName,
        #[RelatedResourceOf(Bulb::class)]
        public readonly Option $spareBulb,
    ) {}
}
