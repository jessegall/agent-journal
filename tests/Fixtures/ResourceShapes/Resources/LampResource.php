<?php

declare(strict_types=1);

namespace Tests\Fixtures\ResourceShapes\Resources;

use App\Engine\Data\JournalResource;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\Validation\Ulid;

final class LampResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $name
     * @param  Option<string>  $label
     * @param  string  $shownName
     * @param  bool  $isLit
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $name,
        public readonly string $shownName,
        public readonly Option $label = new None(),
        public readonly bool $isLit = false,
    ) {}
}
