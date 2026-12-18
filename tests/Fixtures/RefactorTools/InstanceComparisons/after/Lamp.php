<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\InstanceComparisons;

use App\Engine\Domains\Contracts\InstanceComparator;
use App\Engine\Domains\Concerns\ComparesInstances;
use Override;
/**
 * A lamp with a colour.
 */
final class Lamp implements InstanceComparator
{
    use ComparesInstances;
    public function __construct(public readonly string $colour) {}

    /**
     * The colour the lamp is known by.
     */
    public function key(): string
    {
        return $this->colour;
    }
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function equals(InstanceComparator $other): bool
    {
        return $other instanceof self && $this->key() === $other->key();
    }
}
