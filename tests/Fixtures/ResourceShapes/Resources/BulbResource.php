<?php

declare(strict_types=1);

namespace Tests\Fixtures\ResourceShapes\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;

#[Generated('resource-shapes')]
final class BulbResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  int  $watts
     * @param  string  $lampId
     */
    public function __construct(
        public readonly string $id,
        public readonly int $watts,
        public readonly string $lampId,
    ) {}
}
