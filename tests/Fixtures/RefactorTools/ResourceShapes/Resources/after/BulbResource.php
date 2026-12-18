<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ResourceShapes\Resources;

use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use App\Engine\Options\None;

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
        public readonly Option $lamp = new None(),
    ) {}
}
