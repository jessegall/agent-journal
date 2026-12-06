<?php

declare(strict_types=1);

namespace App\Support\Values\Concerns;

/**
 * A string value sent as its text wherever it is encoded as JSON, such as an Inertia prop read lazily.
 */
trait SerializesAsText
{
    public function jsonSerialize(): string
    {
        return (string) $this;
    }
}
