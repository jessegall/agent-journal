<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ResourceShapes\Resources;

use App\Engine\Data\JournalResource;
use Spatie\LaravelData\Attributes\Validation\Ulid;

final class LampResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $name
     * @param  string  $shownName
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $name,
        public readonly string $shownName,
    ) {}
}
