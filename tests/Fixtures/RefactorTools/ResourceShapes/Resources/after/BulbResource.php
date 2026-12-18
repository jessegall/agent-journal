<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ResourceShapes\Resources;

use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Tests\Fixtures\RefactorTools\ResourceShapes\Models\Lamp;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Attributes\Generated;

#[Generated('resource-shapes')]
final class BulbResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $lampId
     * @param  int  $watts
     * @param  Option<LampResource>  $lamp
     */
    public function __construct(
        public readonly string $id,
        public readonly string $lampId,
        public readonly int $watts,
        #[RelatedResourceOf(Lamp::class)]
        public readonly Option $lamp,
    ) {}
}
