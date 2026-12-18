<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ResourceShapes\Resources;

use App\Engine\Data\JournalResource;

final class BulbResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $lampId
     */
    public function __construct(
        public readonly string $id,
        public readonly string $lampId,
    ) {}
}
