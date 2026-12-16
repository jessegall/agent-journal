<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data\Concerns;

/**
 * A change that carries the fingerprint of the review its author saw.
 */
trait HasPreview
{
    /**
     * The same change with the fingerprint of the review.
     */
    public function seenAs(string $preview): static
    {
        return clone ($this, ['preview' => $preview]);
    }
}
