<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ResourceShapes\Resources;

use App\Engine\Data\JournalResource;
use App\Engine\Attributes\Generated;

#[Generated('resource-shapes')]
final class ShadeResource extends JournalResource
{
    public function __construct(
        public readonly string $id,
        public readonly string $colour,
    ) {}
}
