<?php

declare(strict_types=1);

namespace App\Agents\Data;

use Spatie\LaravelData\Data;

final class AgentProjectChangeData extends Data
{
    public function __construct(public readonly AgentProjectSetData $previous, public readonly int $revision) {}

    public function after(self|null $previous = null): self
    {
        if ($previous === null || $previous->revision !== $this->revision - 1) {
            return $this;
        }

        return self::from(['previous' => $previous->previous, 'revision' => $this->revision]);
    }
}
