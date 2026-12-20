<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\LocalArgumentRenames;

use App\Engine\Domains\ResourceFilters;

final readonly class ShelfFilters extends ResourceFilters
{
    public static function all(): self
    {
        return new self();
    }

    public function before(string $position): self
    {
        return $this->only($position);
    }

    /**
     * @return list<string>
     */
    public function names(): array
    {
        return ['shelf'];
    }
}
