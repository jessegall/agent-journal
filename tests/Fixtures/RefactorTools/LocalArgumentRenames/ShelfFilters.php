<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\LocalArgumentRenames;

use App\Engine\Domains\ResourceFilters;
use Override;

final readonly class ShelfFilters extends ResourceFilters
{
    #[Override]
    protected function inDefaultOrder(): static
    {
        return $this;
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
